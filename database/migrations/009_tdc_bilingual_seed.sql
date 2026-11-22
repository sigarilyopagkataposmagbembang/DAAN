UPDATE assessments
SET question_count = 15,
    time_limit_minutes = 30,
    passing_percentage = 80,
    passing_score = 80
WHERE title = 'DAAN TDC Practice Examination';

WITH seed(question_text, question_text_fil, explanation, explanation_fil, category_name, difficulty) AS (
    VALUES
    ('What should a driver do when approaching a yellow traffic light and the vehicle can stop safely?', 'Ano ang dapat gawin ng isang drayber kapag may dilaw na ilaw trapiko at ligtas na makakahinto ang sasakyan?', 'A yellow signal warns that the signal phase is changing. A safe stop is appropriate when it can be done without abrupt braking.', 'Hinahayag ng dilaw na ilaw na malapit nang magbago ang signal. Ang ligtas na paghinto ay angkop kapag hindi ito magiging biglaan.', 'Traffic Rules and Regulations', 'beginner'),
    ('At an uncontrolled intersection, which action gives the best defensive result?', 'Sa isang intersection na walang kontrol, anong aksyon ang pinakamainam na depensa?', 'Slow down, observe cross traffic, and yield before entering when another road user has priority or may not yield.', 'Bumagal, suriin ang kabilang trapiko, at magbigay daan bago pumasok kapag may may-priyoridad o maaaring hindi magbigay daan.', 'Traffic Rules and Regulations', 'beginner'),
    ('What should you do if a traffic officer gives a signal that differs from the traffic light?', 'Ano ang dapat gawin kapag ang senyas ng traffic officer ay iba sa ilaw trapiko?', 'An authorized traffic officer is directing traffic and must be followed even when the signal differs from the posted light.', 'Sundin ang awtorisadong traffic officer na kumokontrol sa trapiko kahit magkaiba ito sa ilaw trapiko.', 'Traffic Rules and Regulations', 'intermediate'),
    ('What does a red regulatory road sign usually communicate?', 'Ano ang karaniwang ipinapahiwatig ng pulang regulatory road sign?', 'Red regulatory signs usually indicate a requirement or prohibition that the road user must follow.', 'Karaniwang ipinapahiwatig ng pulang regulatory sign ang isang kailangang sundin o ipinagbabawal na gawain.', 'Road Signs and Pavement Markings', 'beginner'),
    ('What does a broken white lane line permit?', 'Ano ang ibig sabihin ng puting putol-putol na linya sa lane?', 'A broken line generally permits a lane change when it is safe and consistent with other controls.', 'Karaniwang pinapayagan ng putol-putol na linya ang pagpapalit ng lane kapag ligtas at naaayon sa iba pang kontrol sa daan.', 'Road Signs and Pavement Markings', 'beginner'),
    ('How should a pedestrian crossing marking be used by a driver?', 'Paano dapat pakitunguhan ng drayber ang pedestrian crossing marking?', 'Slow, observe, and yield to pedestrians properly using or reasonably expected to use the crossing.', 'Bumagal, magmasid, at magbigay daan sa mga pedestrian na gumagamit o inaasahang tatawid sa pedestrian crossing.', 'Road Signs and Pavement Markings', 'beginner'),
    ('What is the main goal of defensive driving?', 'Ano ang pangunahing layunin ng defensive driving?', 'Defensive driving anticipates hazards and maintains enough time and space to respond safely.', 'Inaanticipa ng defensive driving ang panganib at nagpapanatili ng sapat na oras at espasyo upang ligtas na tumugon.', 'Safe and Defensive Driving', 'beginner'),
    ('How should you respond to reduced visibility during heavy rain?', 'Paano dapat tumugon sa mababang visibility habang malakas ang ulan?', 'Reduce speed, increase following distance, use appropriate headlights, and stop safely if conditions become too risky.', 'Pabain ang bilis, dagdagan ang pagitan, gumamit ng angkop na headlight, at ligtas na huminto kung masyadong delikado ang kondisyon.', 'Safe and Defensive Driving', 'intermediate'),
    ('Why should a driver leave a safe following distance?', 'Bakit dapat maglaan ng ligtas na distansya sa sasakyang nasa unahan?', 'Safe space allows time to react and stop as traffic, weather, or road conditions change.', 'Nagbibigay ang ligtas na distansya ng oras upang tumugon at huminto kapag nagbago ang trapiko, panahon, o kalagayan ng daan.', 'Safe and Defensive Driving', 'beginner'),
    ('What should be checked before starting a vehicle trip?', 'Ano ang dapat suriin bago magsimula ng biyahe?', 'Perform a basic walk-around and check tires, lights, mirrors, visible leaks, fluids, and controls according to the owner manual.', 'Gumawa ng pangunahing walk-around at suriin ang gulong, ilaw, side mirror, visible leaks, fluids, at controls ayon sa owner manual.', 'Basic Vehicle Knowledge', 'beginner'),
    ('What should you do if a red warning indicator appears while driving?', 'Ano ang dapat gawin kung may pulang warning indicator habang nagmamaneho?', 'A red warning is potentially urgent. Stop safely as soon as conditions permit and consult the owner manual or qualified mechanic.', 'Posibleng apurahan ang pulang warning. Ligtas na huminto kapag maaari at tingnan ang owner manual o konsultahin ang kwalipikadong mekaniko.', 'Basic Vehicle Knowledge', 'intermediate'),
    ('Why is correct tire pressure important?', 'Bakit mahalaga ang tamang tire pressure?', 'Correct pressure supports handling, braking, tire life, and can reduce the risk of tire failure.', 'Sinusuportahan ng tamang pressure ang paghawak, pagpreno, habang-buhay ng gulong, at pagbawas sa panganib ng sira sa gulong.', 'Basic Vehicle Knowledge', 'beginner'),
    ('Where should a driver look for the latest official licensing requirements?', 'Saan dapat tingnan ang pinakabagong opisyal na requirements sa lisensya?', 'Use official LTO channels and the LTMS portal because requirements and procedures may change.', 'Gamitin ang opisyal na channel ng LTO at LTMS portal dahil maaaring magbago ang requirements at proseso.', 'Driver Responsibility and Road Safety', 'beginner'),
    ('What is every vehicle occupant''s responsibility regarding seatbelts?', 'Ano ang responsibilidad ng bawat sakay hinggil sa seatbelt?', 'Use an appropriate restraint as required and make sure it is fitted before the vehicle moves.', 'Gamitin ang nararapat na restraint ayon sa requirement at tiyaking maayos ang pagkakagamit bago umandar ang sasakyan.', 'Driver Responsibility and Road Safety', 'beginner'),
    ('What should a motorcycle rider wear for head protection?', 'Ano ang dapat isuot ng rider sa ulo bilang proteksiyon?', 'Use a properly fitted helmet that is in good condition and appropriate for motorcycle use.', 'Gumamit ng helmet na akma ang sukat at maayos ang kondisyon at angkop sa pagmamotor.', 'Driver Responsibility and Road Safety', 'beginner')
)
INSERT INTO questions (
    assessment_id, category_id, prompt, prompt_fil, explanation, explanation_fil,
    position, difficulty, is_active
)
SELECT a.id, c.id, s.question_text, s.question_text_fil, s.explanation,
       s.explanation_fil,
       row_number() OVER (ORDER BY c.name, s.question_text),
       s.difficulty, true
FROM seed s
JOIN assessment_categories c ON c.name = s.category_name
JOIN assessments a ON a.title = 'DAAN TDC Practice Examination'
ON CONFLICT DO NOTHING;

WITH q AS (
    SELECT q.id, q.prompt, q.category_id, c.name
    FROM questions q
    JOIN assessment_categories c ON c.id = q.category_id
    WHERE q.is_active = true
),
choices AS (
    SELECT q.id AS question_id,
           CASE
             WHEN q.prompt LIKE '%yellow traffic light%' THEN 'Stop if it is safe to do so'
             WHEN q.prompt LIKE '%uncontrolled intersection%' THEN 'Slow down and yield when needed'
             WHEN q.prompt LIKE '%traffic officer%' THEN 'Follow the traffic officer'
             WHEN q.prompt LIKE '%red regulatory%' THEN 'A requirement or prohibition'
             WHEN q.prompt LIKE '%broken white%' THEN 'A lane change may be made when safe'
             WHEN q.prompt LIKE '%pedestrian crossing%' THEN 'Yield to people using the crossing'
             WHEN q.prompt LIKE '%main goal%' THEN 'To anticipate hazards and keep a safety margin'
             WHEN q.prompt LIKE '%heavy rain%' THEN 'Reduce speed and increase following distance'
             WHEN q.prompt LIKE '%following distance%' THEN 'To allow enough time to react and stop'
             WHEN q.prompt LIKE '%before starting%' THEN 'Check tires, lights, mirrors, and visible vehicle condition'
             WHEN q.prompt LIKE '%red warning indicator%' THEN 'Stop safely and check the owner manual'
             WHEN q.prompt LIKE '%tire pressure%' THEN 'It supports safe handling and tire condition'
             WHEN q.prompt LIKE '%latest official%' THEN 'The official LTO and LTMS channels'
             WHEN q.prompt LIKE '%seatbelts%' THEN 'Use the restraint properly before moving'
             ELSE 'Wear a correctly fitted motorcycle helmet'
           END AS choice_text,
           CASE
             WHEN q.prompt LIKE '%yellow traffic light%' THEN 'Humarang lamang kung ligtas'
             WHEN q.prompt LIKE '%uncontrolled intersection%' THEN 'Bumagal at magbigay daan kung kailangan'
             WHEN q.prompt LIKE '%traffic officer%' THEN 'Sundin ang traffic officer'
             WHEN q.prompt LIKE '%red regulatory%' THEN 'Isang kailangang sundin o ipinagbabawal'
             WHEN q.prompt LIKE '%broken white%' THEN 'Maaaring magpalit ng lane kung ligtas'
             WHEN q.prompt LIKE '%pedestrian crossing%' THEN 'Magbigay daan sa tumatawid'
             WHEN q.prompt LIKE '%main goal%' THEN 'Umasa sa panganib at magpanatili ng safety margin'
             WHEN q.prompt LIKE '%heavy rain%' THEN 'Pabain ang bilis at dagdagan ang pagitan'
             WHEN q.prompt LIKE '%following distance%' THEN 'Upang magkaroon ng oras sa reaksyon at paghinto'
             WHEN q.prompt LIKE '%before starting%' THEN 'Suriin ang gulong, ilaw, mirror, at kondisyon'
             WHEN q.prompt LIKE '%red warning indicator%' THEN 'Ligtas na huminto at tingnan ang owner manual'
             WHEN q.prompt LIKE '%tire pressure%' THEN 'Sumusuporta ito sa ligtas na hawak at kondisyon'
             WHEN q.prompt LIKE '%latest official%' THEN 'Opisyal na channel ng LTO at LTMS'
             WHEN q.prompt LIKE '%seatbelts%' THEN 'Gamitin nang maayos ang restraint bago umandar'
             ELSE 'Gumamit ng helmet na akma ang sukat'
           END AS choice_text_fil,
           0 AS position,
           true AS is_correct
    FROM q
    UNION ALL
    SELECT id, 'Continue at the same speed', 'Magpatuloy sa parehong bilis', 1, false FROM q
    UNION ALL
    SELECT id, 'Ignore the warning', 'Huwag pansinin ang babala', 2, false FROM q
    UNION ALL
    SELECT id, 'Use the road only as other drivers do', 'Gamitin ang daan ayon sa ginagawa ng iba', 3, false FROM q
)
INSERT INTO answer_choices (question_id, choice_text, choice_text_fil, is_correct, position)
SELECT question_id, choice_text, choice_text_fil, is_correct, position
FROM choices
ON CONFLICT DO NOTHING;
