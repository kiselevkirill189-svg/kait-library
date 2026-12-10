## Метрики кода М09 до

Дата замера: 10.12.2026 16:52

### Строки кода

| Язык | Файлов | Код | Комментарии | Пустые |
|---|---|---|---|---|
| PHP | 26 | 1406 | 66 | 139 |
| JavaScript | 6 | 238 | 6 | 23 |
| CSS | 1 | 133 | 6 | 18 |
| SQL | 2 | 104 | 4 | 14 |
| **Итого** | 35 | 1881 | 82 | 194 |

### Сложность

| Метрика | Значение |
|---|---|
| Функций | 98 |
| Средняя цикломатическая сложность | 2,26 |
| Максимальная сложность | 8 — `api` (public/assets/js/api.js:4) |
| Функций со сложностью > 10 | 0 |
| Функций длиннее 50 строк | 0 |

Перенесите итоговые числа в таблицу `practice/m03/metrics.md`.

## Метрики кода М09 после

Дата замера: 10.12.2026 16:52

### Строки кода

| Язык | Файлов | Код | Комментарии | Пустые |
|---|---|---|---|---|
| PHP | 26 | 1411 | 69 | 141 |
| JavaScript | 6 | 238 | 6 | 23 |
| CSS | 1 | 133 | 6 | 18 |
| SQL | 2 | 104 | 4 | 14 |
| **Итого** | 35 | 1886 | 85 | 196 |

### Сложность

| Метрика | Значение |
|---|---|
| Функций | 99 |
| Средняя цикломатическая сложность | 2,24 |
| Максимальная сложность | 8 — `api` (public/assets/js/api.js:4) |
| Функций со сложностью > 10 | 0 |
| Функций длиннее 50 строк | 0 |

Перенесите итоговые числа в таблицу `practice/m03/metrics.md`.


## Целевой файл — PHP, Lizard 1.26.1 и PHPCS PSR-12

### before

```text
No syntax errors detected in m89/tmp/before.php
================================================
  NLOC    CCN   token  PARAM  length  location  
------------------------------------------------
      40      6    230      0      40 ReportService::debtors@8-47@m89/tmp/before.php
      23      3    145      0      23 ReportService::debtorsCsv@52-74@m89/tmp/before.php
       9      1     56      0       9 ReportService::stats@76-84@m89/tmp/before.php
1 file analyzed.
==============================================================
NLOC    Avg.NLOC  AvgCCN  Avg.token  function_cnt    file
--------------------------------------------------------------
     75      24.0     3.3      143.7         3     m89/tmp/before.php

===============================================================================================================
No thresholds exceeded (cyclomatic_complexity > 15 or length > 1000 or nloc > 1000000 or parameter_count > 100)
==========================================================================================
Total nloc   Avg.NLOC  AvgCCN  Avg.token   Fun Cnt  Warning cnt   Fun Rt   nloc Rt
------------------------------------------------------------------------------------------
        75      24.0     3.3      143.7        3            0      0.00    0.00

FILE: m89/tmp/before.php
--------------------------------------------------------------------------------
FOUND 1 ERROR AND 2 WARNINGS AFFECTING 3 LINES
--------------------------------------------------------------------------------
  3 | ERROR   | Each class must be in a namespace of at least one level (a
    |         | top-level vendor name)
    |         | (PSR1.Classes.ClassDeclaration.MissingNamespace)
  6 | WARNING | Line exceeds 120 characters; contains 131 characters
    |         | (Generic.Files.LineLength.TooLong)
 57 | WARNING | Line exceeds 120 characters; contains 157 characters
    |         | (Generic.Files.LineLength.TooLong)
--------------------------------------------------------------------------------

Time: 97ms; Memory: 8MB
```

### after

```text
No syntax errors detected in m89/tmp/repo/src/ReportService.php
================================================
  NLOC    CCN   token  PARAM  length  location  
------------------------------------------------
      28      5    139      0      28 ReportService::debtors@8-35@m89/tmp/repo/src/ReportService.php
      17      2    115      1      18 ReportService::describeOverdueLoan@40-57@m89/tmp/repo/src/ReportService.php
      23      3    145      0      23 ReportService::debtorsCsv@62-84@m89/tmp/repo/src/ReportService.php
       9      1     56      0       9 ReportService::stats@86-94@m89/tmp/repo/src/ReportService.php
1 file analyzed.
==============================================================
NLOC    Avg.NLOC  AvgCCN  Avg.token  function_cnt    file
--------------------------------------------------------------
     80      19.2     2.8      113.8         4     m89/tmp/repo/src/ReportService.php

===============================================================================================================
No thresholds exceeded (cyclomatic_complexity > 15 or length > 1000 or nloc > 1000000 or parameter_count > 100)
==========================================================================================
Total nloc   Avg.NLOC  AvgCCN  Avg.token   Fun Cnt  Warning cnt   Fun Rt   nloc Rt
------------------------------------------------------------------------------------------
        80      19.2     2.8      113.8        4            0      0.00    0.00

FILE: m89/tmp/repo/src/ReportService.php
--------------------------------------------------------------------------------
FOUND 1 ERROR AND 2 WARNINGS AFFECTING 3 LINES
--------------------------------------------------------------------------------
  3 | ERROR   | Each class must be in a namespace of at least one level (a
    |         | top-level vendor name)
    |         | (PSR1.Classes.ClassDeclaration.MissingNamespace)
  6 | WARNING | Line exceeds 120 characters; contains 131 characters
    |         | (Generic.Files.LineLength.TooLong)
 67 | WARNING | Line exceeds 120 characters; contains 157 characters
    |         | (Generic.Files.LineLength.TooLong)
--------------------------------------------------------------------------------

Time: 43ms; Memory: 8MB
```
