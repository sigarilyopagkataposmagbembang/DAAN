CREATE TABLE learning_categories (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name varchar(120) NOT NULL UNIQUE,
    slug varchar(140) NOT NULL UNIQUE,
    description text NOT NULL,
    icon varchar(60) NOT NULL DEFAULT 'book-open',
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE learning_materials (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    title varchar(200) NOT NULL,
    slug varchar(220) NOT NULL UNIQUE,
    description text NOT NULL,
    content text NOT NULL DEFAULT '',
    category_id uuid NOT NULL REFERENCES learning_categories(id) ON DELETE RESTRICT,
    material_type varchar(40) NOT NULL
        CHECK (material_type IN ('article', 'pdf', 'image', 'external', 'video')),
    resource_url text,
    thumbnail_url text,
    estimated_reading_time integer NOT NULL CHECK (estimated_reading_time > 0),
    is_published boolean NOT NULL DEFAULT true,
    published_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK (
        (material_type = 'article' AND btrim(content) <> '')
        OR material_type IN ('pdf', 'image', 'external', 'video')
    )
);

CREATE INDEX learning_materials_published_category_idx
    ON learning_materials (category_id, published_at DESC)
    WHERE is_published = true;
CREATE INDEX learning_materials_published_type_idx
    ON learning_materials (material_type, published_at DESC)
    WHERE is_published = true;
CREATE INDEX learning_materials_search_idx
    ON learning_materials USING gin (
        to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(description, '') || ' ' || coalesce(content, ''))
    )
    WHERE is_published = true;

CREATE TABLE user_learning_progress (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    material_id uuid NOT NULL REFERENCES learning_materials(id) ON DELETE CASCADE,
    status varchar(20) NOT NULL DEFAULT 'not_started'
        CHECK (status IN ('not_started', 'in_progress', 'completed')),
    completed_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (user_id, material_id)
);

CREATE INDEX user_learning_progress_user_completion_idx
    ON user_learning_progress (user_id, completed_at DESC)
    WHERE completed_at IS NOT NULL;

CREATE TABLE user_bookmarks (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    material_id uuid NOT NULL REFERENCES learning_materials(id) ON DELETE CASCADE,
    created_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (user_id, material_id)
);

CREATE INDEX user_bookmarks_user_created_idx
    ON user_bookmarks (user_id, created_at DESC);

ALTER TABLE learning_categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE learning_materials ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_learning_progress ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_bookmarks ENABLE ROW LEVEL SECURITY;

INSERT INTO learning_categories (name, slug, description, icon) VALUES
    ('Traffic Rules and Regulations', 'traffic-rules', 'Philippine traffic laws, road regulations, signs, right-of-way, violations, and penalties.', 'landmark'),
    ('Road Signs and Markings', 'road-signs', 'Regulatory and warning signs, informative signs, markings, and traffic light signals.', 'traffic-cone'),
    ('Defensive Driving', 'defensive-driving', 'Safe practices, hazard awareness, accident prevention, and different road conditions.', 'shield-check'),
    ('Basic Vehicle Knowledge', 'vehicle-knowledge', 'Vehicle components, maintenance, dashboard indicators, and basic inspection.', 'wrench'),
    ('Driver''s Licensing Guide', 'licensing-guide', 'Student permit and professional or non-professional license application information.', 'badge-check'),
    ('Road Safety and Awareness', 'road-safety', 'Pedestrian and motorcycle safety, protective equipment, and emergency awareness.', 'heart-pulse')
ON CONFLICT (slug) DO UPDATE SET
    name = EXCLUDED.name,
    description = EXCLUDED.description,
    icon = EXCLUDED.icon;

INSERT INTO learning_materials (
    title, slug, description, content, category_id, material_type, resource_url,
    estimated_reading_time, is_published, published_at
)
SELECT seed.title, seed.slug, seed.description, seed.content,
       category.id, seed.material_type, seed.resource_url,
       seed.reading_time, true, now()
FROM (
    VALUES
    ('Understanding Philippine Traffic Signs', 'understanding-philippine-traffic-signs',
     'Learn the purpose of regulatory, warning, and informational signs before using public roads.',
     '<h2>Use signs as immediate instructions</h2><p>Road signs communicate rules or hazards before a driver has time to ask questions. Regulatory signs tell you what you must or must not do, warning signs alert you to conditions ahead, and informative signs provide guidance or route information.</p><h2>Read the sign and the road together</h2><p>A sign may apply to a short section, an intersection, or a particular direction. Check lane markings, nearby signals, and posted conditions rather than treating a sign in isolation.</p><p><strong>Official reference:</strong> Land Transportation Office, <a href="https://lto.gov.ph/" target="_blank" rel="noopener noreferrer">lto.gov.ph</a>. Requirements and sign implementation can change, so verify current guidance with LTO or the local road authority.</p>',
     'Traffic Rules and Regulations', 'article', NULL, 5),
    ('Right-of-Way and Intersections', 'right-of-way-and-intersections',
     'A practical explanation of yielding, intersections, and avoiding assumptions at crossings.',
     '<h2>Right-of-way is a duty to avoid a collision</h2><p>A person who technically has the right-of-way should still proceed carefully. Yield to vehicles or pedestrians already in an intersection when conditions require it, and never assume another road user will follow the rule.</p><h2>Approach intersections in stages</h2><p>Slow down, scan for cross traffic, check both directions, and look for pedestrians and cyclists. Traffic control devices and authorized officers may override ordinary expectations.</p><p><strong>Official reference:</strong> Republic Act No. 4136 and current LTO guidance. Consult <a href="https://lto.gov.ph/" target="_blank" rel="noopener noreferrer">lto.gov.ph</a> for official interpretations and updates.</p>',
     'Traffic Rules and Regulations', 'article', NULL, 6),
    ('Common Traffic Violations and How to Avoid Them', 'common-traffic-violations',
     'Recognize frequent safety risks and verify enforcement rules through official sources.',
     '<h2>Good compliance is proactive</h2><p>Frequent violations commonly involve improper lane use, disregarding traffic control devices, unsafe stopping or parking, not carrying required documents, and failing to follow road signs. Penalties vary by rule and circumstance.</p><h2>Prepare before driving</h2><p>Check your route, vehicle, required credentials, and local restrictions. This article does not provide a penalty schedule: fines and sanctions can change and may depend on the implementing agency and offense record.</p><p><strong>Official reference:</strong> <a href="https://lto.gov.ph/" target="_blank" rel="noopener noreferrer">Land Transportation Office</a>. Confirm the latest offense categories and penalties before relying on any summary.</p>',
     'Traffic Rules and Regulations', 'article', NULL, 5),
    ('Reading Road Markings', 'reading-road-markings',
     'Understand lane lines, arrows, pedestrian crossings, and stop or yield markings.',
     '<h2>Markings are part of traffic control</h2><p>Solid and broken lines communicate whether crossing is permitted. Direction arrows help confirm the intended use of a lane, while crosswalk and stop markings identify areas that require special attention.</p><h2>Observe combinations of cues</h2><p>Road markings work with signs and signals. For example, a solid center line may prohibit overtaking while an approaching intersection has additional instructions.</p><p><strong>Official reference:</strong> <a href="https://mmda.gov.ph/" target="_blank" rel="noopener noreferrer">Metropolitan Manila Development Authority</a> and LTO guidance for applicable road and traffic controls.</p>',
     'Road Signs and Markings', 'article', NULL, 4),
    ('Traffic Light Signals and Pedestrian Signals', 'traffic-light-pedestrian-signals',
     'Recognize what vehicle and pedestrian signals require in normal and unusual conditions.',
     '<h2>Follow the active indication</h2><p>A green signal generally permits movement subject to right-of-way and traffic conditions; a yellow signal means a safe stop may be possible, while a red signal requires stopping at the correct line. Pedestrian signals should be considered together with the vehicle phase and crossing visibility.</p><h2>Do not move only because the signal changed</h2><p>Before entering an intersection, check for vehicles, motorcycles, bicycles, and people already crossing. Local signal timing or an authorized traffic officer may change the normal interpretation.</p>',
     'Road Signs and Markings', 'article', NULL, 5),
    ('Road Signs Reference', 'official-road-signs-reference',
     'Open the official LTO website to locate current sign and licensing references.',
     '<h2>Use official sources for current material</h2><p>Government agencies publish advisories and reference information that may be updated. Use this external reference to find the LTO''s current road safety, licensing, and public information materials.</p>',
     'Road Signs and Markings', 'external', 'https://lto.gov.ph/', 3),
    ('The Defensive Driving Scan', 'defensive-driving-scan',
     'Use a repeatable visual scan to spot hazards earlier and create a safer margin.',
     '<h2>Look beyond the vehicle in front</h2><p>Scan ahead, check mirrors, inspect intersections, and watch shoulders or sidewalks for sudden movement. Search for exits, road surface changes, and changing traffic flow.</p><h2>Make space for uncertainty</h2><p>Defensive driving means maintaining a margin that gives you time to respond. Adjust speed and following distance for weather, traffic, visibility, and road type.</p><h2>Anticipate, do not predict perfectly</h2><p>Reduce risk by identifying what other road users might do and positioning the vehicle so that a possible mistake does not become a crash.</p>',
     'Defensive Driving', 'article', NULL, 6),
    ('Safe Driving in Heavy Rain', 'safe-driving-heavy-rain',
     'Practical measures for low visibility, flooded roads, and reduced tire grip.',
     '<h2>Reduce speed and increase margin</h2><p>Wet roads reduce tire grip and extend stopping distance. Use headlights for visibility and avoid abrupt steering or braking.</p><h2>Do not assume flooded roads are safe</h2><p>Moving water can hide potholes, road damage, or sufficient depth to stall or sweep a vehicle. If water is difficult to judge or authorities advise a route closure, use a safer route or wait where it is safe to do so.</p><p><strong>Practical reminder:</strong> Follow local road advisories and never drive through flooded areas simply because another vehicle is doing so.</p>',
     'Defensive Driving', 'article', NULL, 5),
    ('Avoiding and Managing Road Hazards', 'road-hazard-management',
     'Identify changing road surfaces and reduce the risk of an avoidable incident.',
     '<h2>Classify hazards early</h2><p>Look for stationary objects, moving vehicles, pedestrians, animals, loose cargo, road defects, and debris. Increase your viewing distance when speed or visibility changes.</p><h2>Choose a lower-risk response</h2><p>Brake smoothly, steer only as needed, and protect space on all sides. Sudden maneuvers can create a secondary collision, especially in close traffic.</p>',
     'Defensive Driving', 'article', NULL, 5),
    ('Pre-Drive Vehicle Inspection', 'pre-drive-vehicle-inspection',
     'A beginner-friendly walk-around for tires, lights, fluids, mirrors, and visible damage.',
     '<h2>Check what can be seen before starting</h2><p>Inspect tires for obvious damage or low pressure, confirm lights and signals work, check mirrors and glass for clear visibility, and look beneath the vehicle for leaks.</p><h2>Check the cabin and controls</h2><p>Confirm that the seat, mirrors, steering, brakes, horn, parking brake, and warning indicators are ready for use. Follow the vehicle owner''s manual for the correct inspection and service schedule.</p>',
     'Basic Vehicle Knowledge', 'article', NULL, 6),
    ('Understanding Dashboard Warning Indicators', 'dashboard-warning-indicators',
     'Learn why warning lights need immediate attention and why the owner manual is essential.',
     '<h2>Do not ignore illuminated warnings</h2><p>Color and symbol indicate different levels of urgency, but the exact meaning varies by vehicle. A red warning can require stopping safely as soon as conditions permit.</p><h2>Use the owner manual</h2><p>For an unfamiliar indicator, consult the vehicle''s manual and confirm whether it is a reminder, system status, or fault. Do not continue operating a vehicle with an unresolved safety warning.</p>',
     'Basic Vehicle Knowledge', 'article', NULL, 5),
    ('Basic Motorcycle and Automobile Safety Checks', 'basic-vehicle-safety-checks',
     'Review equipment and checks that apply differently to motorcycles and automobiles.',
     '<h2>Automobiles and motorcycles share core preparation</h2><p>Both require working controls, correct tire condition, adequate visibility, and clear routes. Motorcycles additionally require a helmet and a secure fit.</p><h2>Motorcycle fit matters</h2><p>Controls, mirrors, rider position, and protective equipment should support control and comfort. Riders should use a helmet that is correctly fitted and appropriate for local rules and conditions.</p>',
     'Basic Vehicle Knowledge', 'article', NULL, 6),
    ('Student Permit: Preparing an Application', 'student-permit-preparation',
     'A checklist for preparing a student permit application without inventing requirements.',
     '<h2>Verify the current checklist before filing</h2><p>Requirements can change, and accepted documents may differ by application location or current agency policy. Use the official LTO or LTMS portal to confirm eligibility, identity documents, medical requirements, fees, and appointment steps.</p><h2>Prepare accurately</h2><p>Use consistent personal information across your application and bring original or valid supporting documents as directed. This guide is educational and does not replace official instructions.</p><p><strong>Official portal:</strong> <a href="https://portal.lto.gov.ph/" target="_blank" rel="noopener noreferrer">LTMS Portal</a> and <a href="https://lto.gov.ph/" target="_blank" rel="noopener noreferrer">LTO</a>.</p>',
     'Driver''s Licensing Guide', 'external', 'https://lto.gov.ph/', 5),
    ('Understanding Driver License Classifications', 'driver-license-classifications',
     'Learn the purpose of student permits and professional and non-professional classifications.',
     '<h2>Classification determines intended use and authority</h2><p>License classifications correspond to vehicle categories and eligibility rules. A student permit is preparatory, while non-professional and professional classifications have different intended uses and restrictions.</p><h2>Do not assume a license covers every vehicle</h2><p>The LTO may specify restrictions or categories. Verify the exact classification and restrictions printed on a license or shown in the official portal.</p>',
     'Driver''s Licensing Guide', 'article', NULL, 6),
    ('License Application Process: What to Confirm', 'license-application-process',
     'Prepare for an application by checking official steps, records, and practical exams.',
     '<h2>Confirm the sequence directly</h2><p>A license application can involve an account, physical or medical requirements, a written or theoretical assessment, a practical test, and document submission. The exact sequence and accepted channels should be checked on official LTO services.</p><h2>Keep documents consistent and accessible</h2><p>Use the name and information registered on your valid documents. Check whether original documents or copies are required and whether appointments are necessary before traveling.</p>',
     'Driver''s Licensing Guide', 'article', NULL, 6),
    ('Pedestrian Safety and Safe Crossing', 'pedestrian-safety',
     'Understand the shared responsibility of drivers and people using sidewalks and crossings.',
     '<h2>Slow near activity and crosswalks</h2><p>Look for people entering or already in a crossing, especially near schools, intersections, and public transport stops. Yield according to local road rules and give people enough space to cross.</p><h2>Visibility and distraction affect both sides</h2><p>Reduce speed at blind spots and avoid assuming a pedestrian can see or hear a vehicle. Nighttime and rain require additional attention.</p>',
     'Road Safety and Awareness', 'article', NULL, 5),
    ('Motorcycle Safety and Protective Equipment', 'motorcycle-safety-equipment',
     'Review the role of a fitted helmet, visibility, and controlled riding.',
     '<h2>Protective equipment does not replace safe riding</h2><p>A helmet, appropriate clothing, and visible gear support protection, while speed, positioning, and hazard awareness remain essential. Helmet fit and condition should follow manufacturer and applicable road-safety guidance.</p><h2>Separate riding technique from transport rules</h2><p>This material is educational only. Riders should verify local passenger, helmet, licensing, and road rules with LTO and relevant agencies.</p>',
     'Road Safety and Awareness', 'article', NULL, 5),
    ('Seatbelt, Helmet, and Emergency Awareness', 'seatbelt-helmet-emergency-awareness',
     'A quick guide to restraint use and immediate steps after an emergency.',
     '<h2>Use restraints before moving</h2><p>Every occupant should use the restraint designed for that seating position. Motorcyclists should use an approved helmet and ensure the chin strap is secure before departure.</p><h2>Know what to do after a crash</h2><p>Move to a safe location if it is safe to do so, avoid additional danger, and contact emergency services or the responsible authorities for serious injuries or road blockage. Do not admit fault or provide a legal conclusion at the scene; record facts and exchange required information.</p>',
     'Road Safety and Awareness', 'article', NULL, 6)
) AS seed(title, slug, description, content, category_name, material_type, resource_url, reading_time)
JOIN learning_categories category ON category.name = seed.category_name
ON CONFLICT (slug) DO UPDATE SET
    title = EXCLUDED.title,
    description = EXCLUDED.description,
    content = EXCLUDED.content,
    category_id = EXCLUDED.category_id,
    material_type = EXCLUDED.material_type,
    resource_url = EXCLUDED.resource_url,
    estimated_reading_time = EXCLUDED.estimated_reading_time,
    is_published = true,
    updated_at = now();
