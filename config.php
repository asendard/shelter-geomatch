<?php
return [
 'dsn'=>getenv('SGM_DSN'), 'user'=>getenv('SGM_USER'), 'password'=>getenv('SGM_PASSWORD') ?: '',
 'routing'=>rtrim(getenv('OSRM_BASE_URL') ?: '', '/'), 'profile'=>'driving',
 'budget'=>max(0,(int)(getenv('DAILY_AUTOCOMPLETE_BUDGET') === false ? 300 : getenv('DAILY_AUTOCOMPLETE_BUDGET'))),
];
