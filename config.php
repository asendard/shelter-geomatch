<?php
return [
 'dsn'=>getenv('SGM_DSN'), 'user'=>getenv('SGM_USER'), 'password'=>getenv('SGM_PASSWORD') ?: '',
 'routing'=>getenv('SGM_DEMO')==='1' && getenv('SGM_MATRIX')==='1' ? 'geoapify' : rtrim(getenv('OSRM_BASE_URL') ?: '', '/'), 'profile'=>'driving',
 'budget'=>min(300,max(0,(int)(getenv('DAILY_AUTOCOMPLETE_BUDGET') === false ? 100 : getenv('DAILY_AUTOCOMPLETE_BUDGET')))),
];


