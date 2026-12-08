<?php

return [
    'delai_jours' => (int) env('ARCHIVAGE_DELAI_JOURS', 365),
    'conservation_annees' => (int) env('ARCHIVAGE_CONSERVATION_ANNEES', 10),
];
