<?php

// The existing Angular client sends the action name as a query parameter.
// Keeping this route shape avoids changing the frontend URL structure.
$router->get('/', 'ApiController@handle');
$router->post('/', 'ApiController@handle');
$router->put('/', 'ApiController@handle');
$router->delete('/', 'ApiController@handle');
