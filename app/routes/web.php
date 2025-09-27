<?php
get('/', 'HomeController@index');

// Rutas de communities
get('/communities', 'CommunityController@index');
get('/communities/create', ['CommunityController@create','middleware'=>['auth']]);
post('/communities', ['CommunityController@store','middleware'=>['auth']]);
get('/c/{slug}', 'CommunityController@show');
get('/c/{slug}/admin', ['CommunityController@admin','middleware'=>['auth']]);
post('/c/{slug}/update', ['CommunityController@update','middleware'=>['auth']]);
post('/c/{slug}/moderators/add', ['CommunityController@addModerator','middleware'=>['auth']]);
post('/c/{slug}/moderators/remove', ['CommunityController@removeModerator','middleware'=>['auth']]);

// Rutas de posts
get('/posts', 'PostController@index');
get('/posts/create', ['PostController@create','middleware'=>['auth']]);
post('/posts', ['PostController@store','middleware'=>['auth']]);

// Rutas de encuestas (polls)
get('/polls', 'PollController@index');
get('/polls/create', ['PollController@create','middleware'=>['auth']]);
post('/polls', ['PollController@store','middleware'=>['auth']]);
get('/polls/{id:\d+}', 'PollController@show');
post('/polls/{id:\d+}/vote', ['PollController@vote','middleware'=>['auth']]);

// Rutas de mensajes (messages)
get('/messages', ['MessageController@index','middleware'=>['auth']]);
get('/messages/{id:\d+}', ['MessageController@thread','middleware'=>['auth']]);
get('/messages/with/{username}', ['MessageController@with','middleware'=>['auth']]);
post('/messages/{id:\d+}/send', ['MessageController@send','middleware'=>['auth']]);
post('/messages/start', ['MessageController@startOrOpen','middleware'=>['auth']]);

get('/login', 'AuthController@showLogin');
post('/login', 'AuthController@login');
post('/login/web3', 'AuthController@loginWeb3');
get('/register', 'AuthController@showRegister');
post('/register', 'AuthController@register');
get('/logout', ['AuthController@logout','middleware'=>['auth']]);

// Rutas de memberships/planes
get('/memberships', ['MembershipController@index','middleware'=>['auth']]);
post('/memberships/subscribe', ['MembershipController@subscribe','middleware'=>['auth']]);
post('/memberships/cancel', ['MembershipController@cancel','middleware'=>['auth']]);

// Rutas de usuarios/perfil
get('/dashboard', ['UserController@dashboard','middleware'=>['auth']]);
get('/profile/{user}', 'UserController@show');
get('/u/{username}', 'UserController@show');
get('/u/{username}/edit', ['UserController@edit','middleware'=>['auth']]);
post('/u/{username}/update', ['UserController@update','middleware'=>['auth']]);
post('/u/{username}/follow', ['UserController@follow','middleware'=>['auth']]);
post('/u/{username}/unfollow', ['UserController@unfollow','middleware'=>['auth']]);

// Rutas de búsqueda
get('/search', 'SearchController@index');

// Ruta individual de post
get('/posts/{id:\d+}', 'PostController@show');

// Rutas de promociones
get('/promotions', ['PromotionController@index','middleware'=>['auth']]);
post('/promotions', ['PromotionController@store','middleware'=>['auth']]);

// Rutas de admin (si es admin)
get('/admin', ['AdminController@dashboard','middleware'=>['auth','admin']]);
get('/admin/users', ['AdminController@users','middleware'=>['auth','admin']]);
get('/admin/reports', ['AdminController@reports','middleware'=>['auth','admin']]);
get('/admin/ads', ['AdminController@ads','middleware'=>['auth','admin']]);

// Rutas de creator
get('/creator/apply', ['CreatorController@applyForm','middleware'=>['auth']]);
post('/creator/apply', ['CreatorController@apply','middleware'=>['auth']]);
get('/creator/status', ['CreatorController@status','middleware'=>['auth']]);

// Rutas de rewards
get('/rewards', ['RewardController@index','middleware'=>['auth']]);
get('/rewards/{id:\d+}', ['RewardController@show','middleware'=>['auth']]);
post('/rewards/{id:\d+}/request', ['RewardController@requestOne','middleware'=>['auth']]);
post('/rewards/request-all', ['RewardController@requestAll','middleware'=>['auth']]);