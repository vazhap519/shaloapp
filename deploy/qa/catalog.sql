-- Synthetic data for an empty, ephemeral CI database only.
BEGIN;
DO $$
BEGIN
    IF current_database() <> 'qa_stack' OR EXISTS (SELECT FROM tours) OR EXISTS (SELECT FROM posts) THEN
        RAISE EXCEPTION 'Expected empty QA catalog';
    END IF;
END $$;

INSERT INTO tours (title,slug,category,short_description,full_description,duration_days,price,is_active,sort_order,updated_at)
SELECT 'Tour ' || i, 'tour-' || i, (ARRAY['wine','mountain','oneday','multiday'])[1 + (i % 4)], repeat('Trip ',24),
       repeat('Itinerary ',150), '3', 100 + i % 400, i <= 2000, i, '2026-01-01'
FROM generate_series(1,50000) i;

INSERT INTO posts (title,slug,category,excerpt,content,is_published,sort_order,published_at,updated_at)
SELECT 'Article ' || i, 'article-' || i, 'group' || (i % 10), repeat('Travel ',20),
       repeat('Article ',200), i <= 2000, i, '2026-01-01', '2026-01-01'
FROM generate_series(1,50000) i;
COMMIT;
ANALYZE tours;
ANALYZE posts;
