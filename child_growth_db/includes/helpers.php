<?php
// Builds an ORDER BY expression that sorts ages such as "Birth", "6 weeks", "9 months" and "2 years".
function age_order_sql(string $column): string {
    return "CASE
        WHEN $column LIKE '%week%' THEN CAST($column AS UNSIGNED) / 4
        WHEN $column LIKE '%year%' THEN CAST($column AS UNSIGNED) * 12
        ELSE CAST($column AS UNSIGNED)
    END";
}
