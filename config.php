<?php
return [
 'dsn'=>getenv('SGM_DSN'), 'user'=>getenv('SGM_USER'), 'password'=>(string)getenv('SGM_PASSWORD'),
 'routing'=>getenv('SGM_GEO_KEY') && getenv('SGM_MATRIX')!=='0' ? 'geoapify' : rtrim(getenv('OSRM_BASE_URL') ?: '', '/'), 'profile'=>'driving',
 'thresholds'=>explode(',',getenv('SGM_THRESHOLDS') ?: '3,5,8,12,20'),
 'budget'=>min(300,max(0,(int)(getenv('DAILY_AUTOCOMPLETE_BUDGET') === false ? 300 : getenv('DAILY_AUTOCOMPLETE_BUDGET')))),
];
