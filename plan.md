- horizon
- убрать из индексации description null и изображения is_main
- создание архивов для восстановления
- создание дампа бд
- либо дампы приложения
php artisan scout:import App\\Post
php artisan tntsearch:import App\\Post
Post::search('Bugs Bunny')->get();
php artisan scout:status

- возможно использовать франкен
- Для тегов добавить dto