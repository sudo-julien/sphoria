<?php
/**
 * Rutas Mejoradas con Sistema Completo de Promoción y Apuestas
 * Implementación completa de todas las funcionalidades
 */

// Página principal
get('/', 'HomeController@index');

// Rutas de autenticación
get('/login', 'AuthController@login');
post('/login', 'AuthController@login');
post('/login/web3', 'AuthController@loginWeb3');
get('/register', 'AuthController@register');
post('/register', 'AuthController@register');

// Rutas de logout mejoradas
get('/logout', 'LogoutController@logout');
post('/logout', 'LogoutController@logoutPost');
get('/logout/confirm', ['LogoutController@confirm','middleware'=>['auth']]);
post('/logout/confirm', ['LogoutController@confirmPost','middleware'=>['auth']]);
get('/logout/all', ['LogoutController@logoutAll','middleware'=>['auth']]);
get('/logout/force', ['LogoutController@forceLogout','middleware'=>['auth']]);

// Rutas de comunidades
get('/communities', 'CommunityController@index');
get('/communities/create', ['CommunityController@create','middleware'=>['auth']]);
post('/communities', ['CommunityController@store','middleware'=>['auth']]);
get('/c/{slug}', 'CommunityController@show');
get('/c/{slug}/admin', ['CommunityController@admin','middleware'=>['auth']]);
post('/c/{slug}/update', ['CommunityController@update','middleware'=>['auth']]);
post('/c/{slug}/moderators/add', ['CommunityController@addModerator','middleware'=>['auth']]);
post('/c/{slug}/moderators/remove', ['CommunityController@removeModerator','middleware'=>['auth']]);

// Rutas de posts (solo en comunidades)
get('/posts', ['PostController@index','middleware'=>['auth']]);
get('/posts/create', ['PostController@create','middleware'=>['auth']]);
post('/posts', ['PostController@store','middleware'=>['auth']]);
get('/posts/{id}', 'PostController@show');
post('/posts/{id}/react', ['PostController@react','middleware'=>['auth']]);
post('/posts/{id}/delete', ['PostController@destroy','middleware'=>['auth']]);
post('/posts/{id}/promote', ['PostController@promote','middleware'=>['auth']]);

// Rutas de encuestas integradas
get('/polls', 'PollController@index');
post('/polls/{id}/vote', ['PollController@vote','middleware'=>['auth']]);
post('/polls/{id}/end', ['PollController@end','middleware'=>['auth']]);
get('/polls/{id}/results', 'PollController@results');
get('/polls/my', ['PollController@my','middleware'=>['auth']]);
get('/polls/participated', ['PollController@participated','middleware'=>['auth']]);

// Rutas de mensajes
get('/messages', ['MessageController@index','middleware'=>['auth']]);
get('/messages/{id:\d+}', ['MessageController@thread','middleware'=>['auth']]);
post('/messages', ['MessageController@send','middleware'=>['auth']]);

// Rutas de usuario
get('/u/{username}', 'UserController@show');
get('/u/{username}/edit', ['UserController@edit','middleware'=>['auth']]);
post('/u/{username}/update', ['UserController@update','middleware'=>['auth']]);
get('/dashboard', ['UserController@dashboard','middleware'=>['auth']]);
get('/notifications', ['UserController@notifications','middleware'=>['auth']]);

// Rutas de membresías
get('/memberships', ['MembershipController@index','middleware'=>['auth']]);
post('/memberships/purchase', ['MembershipController@purchase','middleware'=>['auth']]);

// Rutas de promociones
post('/promotions/post/{id:\d+}', ['PromotionController@storePost','middleware'=>['auth']]);
post('/promotions/community/{id:\d+}', ['PromotionController@storeCommunity','middleware'=>['auth']]);

// Rutas de recompensas
get('/rewards', ['RewardController@index','middleware'=>['auth']]);
get('/rewards/history', ['RewardController@history','middleware'=>['auth']]);

// Rutas de búsqueda
get('/search', 'SearchController@index');

// Rutas de administración
get('/admin', ['AdminController@dashboard','middleware'=>['auth']]);
get('/admin/users', ['AdminController@users','middleware'=>['auth']]);
get('/admin/communities', ['AdminController@communities','middleware'=>['auth']]);
get('/admin/posts', ['AdminController@posts','middleware'=>['auth']]);
get('/admin/polls', ['AdminController@polls','middleware'=>['auth']]);
get('/admin/reports', ['AdminController@reports','middleware'=>['auth']]);

// Rutas de API para AJAX
post('/api/posts/{id}/react', ['PostController@react','middleware'=>['auth']]);
post('/api/posts/{id}/delete', ['PostController@destroy','middleware'=>['auth']]);
post('/api/posts/{id}/promote', ['PostController@promote','middleware'=>['auth']]);
post('/api/polls/{id}/vote', ['PollController@vote','middleware'=>['auth']]);
post('/api/polls/{id}/end', ['PollController@end','middleware'=>['auth']]);

// Rutas de Web3/Wallet
post('/api/wallet/connect', ['AuthController@connectWallet','middleware'=>['auth']]);
post('/api/wallet/disconnect', ['AuthController@disconnectWallet','middleware'=>['auth']]);

// Rutas de notificaciones
get('/api/notifications', ['UserController@getNotifications','middleware'=>['auth']]);
post('/api/notifications/{id}/read', ['UserController@markNotificationRead','middleware'=>['auth']]);

// Rutas de estadísticas
get('/api/stats/user', ['UserController@getStats','middleware'=>['auth']]);
get('/api/stats/community/{id}', 'CommunityController@getStats');

// Rutas de archivos
post('/api/upload/image', ['ImageController@upload','middleware'=>['auth']]);
post('/api/upload/avatar', ['UserController@uploadAvatar','middleware'=>['auth']]);

// Rutas de seguimiento
post('/api/follow/{user_id}', ['UserController@follow','middleware'=>['auth']]);
post('/api/unfollow/{user_id}', ['UserController@unfollow','middleware'=>['auth']]);

// Rutas de comunidades (seguimiento)
post('/api/communities/{id}/join', ['CommunityController@join','middleware'=>['auth']]);
post('/api/communities/{id}/leave', ['CommunityController@leave','middleware'=>['auth']]);

// Rutas de moderación
post('/api/posts/{id}/report', ['PostController@report','middleware'=>['auth']]);
post('/api/posts/{id}/moderate', ['PostController@moderate','middleware'=>['auth']]);

// Rutas de tokens y economía
get('/api/tokens/balance', ['UserController@getTokenBalance','middleware'=>['auth']]);
post('/api/tokens/transfer', ['UserController@transferTokens','middleware'=>['auth']]);
get('/api/tokens/history', ['UserController@getTokenHistory','middleware'=>['auth']]);

// Rutas de configuración
get('/settings', ['UserController@settings','middleware'=>['auth']]);
post('/settings/update', ['UserController@updateSettings','middleware'=>['auth']]);
post('/settings/change-password', ['UserController@changePassword','middleware'=>['auth']]);

// Rutas de verificación
post('/api/verify/email', ['UserController@verifyEmail','middleware'=>['auth']]);
post('/api/verify/wallet', ['UserController@verifyWallet','middleware'=>['auth']]);

// Rutas de analytics
get('/analytics', ['UserController@analytics','middleware'=>['auth']]);
get('/analytics/posts', ['UserController@postAnalytics','middleware'=>['auth']]);
get('/analytics/communities', ['UserController@communityAnalytics','middleware'=>['auth']]);

// Rutas de exportación
get('/export/posts', ['UserController@exportPosts','middleware'=>['auth']]);
get('/export/data', ['UserController@exportData','middleware'=>['auth']]);

// Rutas de integración
post('/api/webhook/stripe', 'WebhookController@stripe');
post('/api/webhook/polygon', 'WebhookController@polygon');

// Rutas de salud del sistema
get('/health', 'HealthController@check');
get('/status', 'HealthController@status');

// Rutas de documentación
get('/docs', 'DocsController@index');
get('/docs/api', 'DocsController@api');

// Rutas de error personalizadas
get('/404', 'ErrorController@notFound');
get('/500', 'ErrorController@serverError');

// Ruta catch-all para SPA (si se implementa) - DESACTIVADA POR ERROR
// any('/app/{path}', 'AppController@index');