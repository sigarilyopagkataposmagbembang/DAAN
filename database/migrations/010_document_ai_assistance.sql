ALTER TABLE documents
    ADD COLUMN IF NOT EXISTS document_type varchar(80) NOT NULL DEFAULT 'other',
    ADD COLUMN IF NOT EXISTS processing_status varchar(20) NOT NULL DEFAULT 'pending'
        CHECK (processing_status IN ('pending', 'processing', 'processed', 'failed', 'deleted')),
    ADD COLUMN IF NOT EXISTS extracted_text text NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS ocr_provider varchar(80),
    ADD COLUMN IF NOT EXISTS processed_at timestamptz,
    ADD COLUMN IF NOT EXISTS confirmed_at timestamptz,
    ADD COLUMN IF NOT EXISTS result_data jsonb NOT NULL DEFAULT '{}'::jsonb;

CREATE TABLE IF NOT EXISTS document_extracted_fields (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    document_id uuid NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
    field_name varchar(100) NOT NULL,
    extracted_value text,
    confidence_score numeric(5,2),
    user_confirmed_value text,
    verification_status varchar(20) NOT NULL DEFAULT 'unverified'
        CHECK (verification_status IN ('unverified', 'reviewed', 'confirmed')),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (document_id, field_name)
);

CREATE TABLE IF NOT EXISTS ai_conversations (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title varchar(180) NOT NULL DEFAULT 'DAAN AI conversation',
    document_id uuid REFERENCES documents(id) ON DELETE SET NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS ai_conversations_user_updated_idx
    ON ai_conversations (user_id, updated_at DESC);

CREATE TABLE IF NOT EXISTS ai_messages (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    conversation_id uuid NOT NULL REFERENCES ai_conversations(id) ON DELETE CASCADE,
    role varchar(20) NOT NULL CHECK (role IN ('user', 'assistant', 'system')),
    message_content text NOT NULL,
    sources jsonb NOT NULL DEFAULT '[]'::jsonb,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS ai_messages_conversation_created_idx
    ON ai_messages (conversation_id, created_at);

CREATE TABLE IF NOT EXISTS knowledge_sources (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    title varchar(180) NOT NULL,
    description text,
    organization varchar(180),
    source_url text,
    category varchar(100),
    publication_date date,
    last_verified_at timestamptz,
    content text NOT NULL,
    processing_status varchar(20) NOT NULL DEFAULT 'approved'
        CHECK (processing_status IN ('draft', 'approved', 'inactive')),
    is_published boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS knowledge_sources_published_category_idx
    ON knowledge_sources (is_published, category);

CREATE TABLE IF NOT EXISTS knowledge_chunks (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    knowledge_source_id uuid NOT NULL REFERENCES knowledge_sources(id) ON DELETE CASCADE,
    chunk_content text NOT NULL,
    chunk_index integer NOT NULL CHECK (chunk_index >= 0),
    created_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (knowledge_source_id, chunk_index)
);

CREATE INDEX IF NOT EXISTS knowledge_chunks_source_idx
    ON knowledge_chunks (knowledge_source_id);

INSERT INTO knowledge_sources (
    title, description, organization, source_url, category, content,
    processing_status, is_published, last_verified_at
) VALUES
    (
        'Land Transportation Office official website',
        'Official public information portal for Philippine licensing and transportation services.',
        'Land Transportation Office',
        'https://lto.gov.ph/',
        'Licensing',
        'The Land Transportation Office is the primary government agency for land transportation licensing and regulation. Current requirements, fees, application channels, medical requirements, and office procedures must be confirmed through the official LTO website or an authorized LTO office because they may change.',
        'approved', true, now()
    ),
    (
        'LTMS Portal',
        'Official online portal for selected LTO transactions and account services.',
        'Land Transportation Office',
        'https://portal.lto.gov.ph/',
        'Licensing',
        'The LTMS Portal is the official online account and selected transaction portal operated for LTO services. Users should verify which transactions, documents, and appointments are currently supported before relying on a procedure.',
        'approved', true, now()
    ),
    (
        'Official Gazette of the Republic of the Philippines',
        'Official publication source for Philippine laws and government issuances.',
        'Official Gazette',
        'https://officialgazette.gov.ph/',
        'Traffic Laws',
        'The Official Gazette may be used to verify Philippine laws and government issuances. Traffic regulations and licensing requirements should be confirmed against current official government sources and implementing rules.',
        'approved', true, now()
    )
ON CONFLICT DO NOTHING;
