DELETE FROM ezpreferences
WHERE name IN ('full_datetime_format', 'short_datetime_format')
    AND (value LIKE '{"date_format":null,%' OR value LIKE '%,"time_format":null}');
