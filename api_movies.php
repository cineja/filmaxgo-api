<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// Configuración de la base de datos
$host = 'sql.freedb.tech';
$username = 'freedb_filmaxgo2026';
$password = 'Vz7#sh&Ex?S6cnB';
$dbname = 'freedb_filmaxgo';

$response = ["success" => false, "message" => "", "data" => []];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    // ============================================================
    // 🔥 FIREBASE CONFIGURACIÓN - TU CLAVE FUNCIONANDO
    // ============================================================
    $FCM_SERVER_KEY = 'AIzaSyAE-QC0K-CuivULzVTWRQHH8xSwjYeYqa0';

    $action = $_POST['action'] ?? $_GET['action'] ?? 'all_tables';

    switch($action) {
        
        // --- ENDPOINTS PARA SLIDER ---
        case 'get_slider':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 10);
            $type = $_GET['type'] ?? $_POST['type'] ?? '';
            
            if (!empty($type)) {
                $sql = "SELECT * FROM slider WHERE type = ? AND is_visible = 1 ORDER BY id DESC LIMIT ?";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(1, $type, PDO::PARAM_STR);
                $stmt->bindValue(2, $limit, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                $sql = "SELECT * FROM slider WHERE is_visible = 1 ORDER BY id DESC LIMIT ?";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(1, $limit, PDO::PARAM_INT);
                $stmt->execute();
            }
            
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Slider obtenido correctamente";
            break;
            
        case 'get_slider_by_id':
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM slider WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $slider = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($slider) {
                if ($slider['type'] == 'movie') {
                    $stmtMovie = $pdo->prepare("SELECT * FROM movies WHERE title LIKE ? AND is_visible = 1 LIMIT 1");
                    $stmtMovie->execute(['%' . $slider['title'] . '%']);
                    $movie = $stmtMovie->fetch(PDO::FETCH_ASSOC);
                    if ($movie) {
                        $slider['movie_details'] = $movie;
                    }
                } else if ($slider['type'] == 'series') {
                    $stmtSeries = $pdo->prepare("SELECT * FROM series WHERE title = ? AND is_visible = 1 LIMIT 1");
                    $stmtSeries->execute([$slider['title']]);
                    $serie = $stmtSeries->fetch(PDO::FETCH_ASSOC);
                    if ($serie) {
                        $slider['series_details'] = $serie;
                    }
                }
                
                $response['data'] = $slider;
                $response['success'] = true;
            } else {
                $response['message'] = "Elemento del slider no encontrado.";
            }
            break;
            
        case 'add_slider':
            $title = $_POST['title'] ?? '';
            $synopsis = $_POST['synopsis'] ?? '';
            $year = $_POST['year'] ?? '';
            $type = $_POST['type'] ?? 'movie';
            $banner_url = $_POST['banner_url'] ?? '';
            $is_visible = $_POST['is_visible'] ?? 1;
            
            if (empty($title) || empty($banner_url)) {
                $response['message'] = "Título y URL del banner son requeridos.";
                break;
            }
            
            $stmtCheck = $pdo->prepare("SELECT id FROM slider WHERE title = ? AND type = ?");
            $stmtCheck->execute([$title, $type]);
            if ($stmtCheck->fetch()) {
                $response['message'] = "Este elemento ya existe en el slider.";
                break;
            }
            
            $stmt = $pdo->prepare("INSERT INTO slider (title, synopsis, year, type, banner_url, is_visible) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $synopsis, $year, $type, $banner_url, $is_visible]);
            
            $response['success'] = true;
            $response['message'] = "Elemento agregado al slider correctamente.";
            $response['inserted_id'] = $pdo->lastInsertId();
            break;
            
        case 'update_slider':
            $id = $_POST['id'] ?? '';
            $title = $_POST['title'] ?? '';
            $synopsis = $_POST['synopsis'] ?? '';
            $year = $_POST['year'] ?? '';
            $type = $_POST['type'] ?? '';
            $banner_url = $_POST['banner_url'] ?? '';
            $is_visible = $_POST['is_visible'] ?? 1;
            
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $updateFields = [];
            $params = [];
            
            if (!empty($title)) {
                $updateFields[] = "title = ?";
                $params[] = $title;
            }
            if (!empty($synopsis)) {
                $updateFields[] = "synopsis = ?";
                $params[] = $synopsis;
            }
            if (!empty($year)) {
                $updateFields[] = "year = ?";
                $params[] = $year;
            }
            if (!empty($type)) {
                $updateFields[] = "type = ?";
                $params[] = $type;
            }
            if (!empty($banner_url)) {
                $updateFields[] = "banner_url = ?";
                $params[] = $banner_url;
            }
            $updateFields[] = "is_visible = ?";
            $params[] = $is_visible;
            
            $params[] = $id;
            
            $sql = "UPDATE slider SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $response['success'] = true;
            $response['message'] = "Elemento del slider actualizado correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'delete_slider':
            $id = $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM slider WHERE id = ?");
            $stmt->execute([$id]);
            
            $response['success'] = true;
            $response['message'] = "Elemento del slider eliminado correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'search_slider':
            $query = $_GET['q'] ?? $_POST['q'] ?? '';
            if (empty($query)) {
                $response['message'] = "Término de búsqueda no proporcionado.";
                break;
            }
            
            $search_term = "%$query%";
            $stmt = $pdo->prepare("SELECT * FROM slider WHERE (title LIKE ? OR synopsis LIKE ? OR type LIKE ?) AND is_visible = 1 ORDER BY id DESC");
            $stmt->execute([$search_term, $search_term, $search_term]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        case 'get_slider_by_type':
            $type = $_GET['type'] ?? $_POST['type'] ?? 'movie';
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 10);
            
            if (empty($type)) {
                $response['message'] = "Tipo no proporcionado.";
                break;
            }
            
            $sql = "SELECT * FROM slider WHERE type = ? AND is_visible = 1 ORDER BY id DESC LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $type, PDO::PARAM_STR);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        case 'get_slider_with_details':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 10);
            
            $sql = "SELECT * FROM slider WHERE is_visible = 1 ORDER BY id DESC LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $sliderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $enhancedItems = [];
            foreach ($sliderItems as $item) {
                $enhancedItem = $item;
                
                if ($item['type'] == 'movie') {
                    $stmtMovie = $pdo->prepare("SELECT * FROM movies WHERE title LIKE ? AND is_visible = 1 LIMIT 1");
                    $stmtMovie->execute(['%' . $item['title'] . '%']);
                    $movie = $stmtMovie->fetch(PDO::FETCH_ASSOC);
                    if ($movie) {
                        $enhancedItem['details'] = $movie;
                        $enhancedItem['player_link'] = $movie['player_link'] ?? '';
                        $enhancedItem['trailer_link'] = $movie['trailer_link'] ?? '';
                    }
                } else if ($item['type'] == 'series') {
                    $stmtSeries = $pdo->prepare("SELECT * FROM series WHERE title = ? AND is_visible = 1 LIMIT 1");
                    $stmtSeries->execute([$item['title']]);
                    $serie = $stmtSeries->fetch(PDO::FETCH_ASSOC);
                    if ($serie) {
                        $enhancedItem['details'] = $serie;
                        $stmtSeasons = $pdo->prepare("SELECT id FROM seasons WHERE series_id = ? AND is_visible = 1 ORDER BY season_number LIMIT 1");
                        $stmtSeasons->execute([$serie['id']]);
                        $season = $stmtSeasons->fetch(PDO::FETCH_ASSOC);
                        if ($season) {
                            $stmtEpisode = $pdo->prepare("SELECT player_link FROM episodes WHERE season_id = ? AND is_visible = 1 ORDER BY episode_number LIMIT 1");
                            $stmtEpisode->execute([$season['id']]);
                            $episode = $stmtEpisode->fetch(PDO::FETCH_ASSOC);
                            if ($episode) {
                                $enhancedItem['player_link'] = $episode['player_link'];
                            }
                        }
                        $enhancedItem['trailer_link'] = $serie['trailer_link'] ?? '';
                    }
                }
                
                $enhancedItems[] = $enhancedItem;
            }
            
            $response['data'] = $enhancedItems;
            $response['success'] = true;
            $response['message'] = "Slider con detalles obtenido correctamente";
            break;
            
        case 'get_random_slider':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 5);
            
            $sql = "SELECT * FROM slider WHERE is_visible = 1 ORDER BY RAND() LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Slider aleatorio obtenido correctamente";
            break;

        // --- EXPLORAR CONTENIDO ---
        case 'get_explore_content':
            $limit_movies = isset($_GET['movies_limit']) ? (int)$_GET['movies_limit'] : (isset($_POST['movies_limit']) ? (int)$_POST['movies_limit'] : 8);
            $limit_series = isset($_GET['series_limit']) ? (int)$_GET['series_limit'] : (isset($_POST['series_limit']) ? (int)$_POST['series_limit'] : 4);
            
            $all_content = [];
            
            $sql_movies = "SELECT *, 'movie' as type FROM movies WHERE is_visible = 1 ORDER BY id DESC LIMIT ?";
            $stmt_movies = $pdo->prepare($sql_movies);
            $stmt_movies->bindValue(1, $limit_movies, PDO::PARAM_INT);
            $stmt_movies->execute();
            $movies = $stmt_movies->fetchAll(PDO::FETCH_ASSOC);
            
            $sql_series = "SELECT *, 'series' as type FROM series WHERE is_visible = 1 ORDER BY id DESC LIMIT ?";
            $stmt_series = $pdo->prepare($sql_series);
            $stmt_series->bindValue(1, $limit_series, PDO::PARAM_INT);
            $stmt_series->execute();
            $series = $stmt_series->fetchAll(PDO::FETCH_ASSOC);
            
            $all_content = array_merge($movies, $series);
            shuffle($all_content);
            
            $response['data'] = $all_content;
            $response['success'] = true;
            $response['message'] = count($all_content) . " elementos para explorar";
            break;
            
        // --- VERIFICAR DISPONIBILIDAD ---
        case 'check_availability':
            $email = $_POST['email'] ?? '';
            $username_check = $_POST['username'] ?? '';
            
            $email_exists = false;
            if (!empty($email)) {
                $stmtEmail = $pdo->prepare("SELECT id FROM register WHERE email = ? LIMIT 1");
                $stmtEmail->execute([$email]);
                $email_exists = $stmtEmail->rowCount() > 0;
            }
            
            $username_exists = false;
            if (!empty($username_check)) {
                $stmtUser = $pdo->prepare("SELECT id FROM register WHERE username = ? LIMIT 1");
                $stmtUser->execute([$username_check]);
                $username_exists = $stmtUser->rowCount() > 0;
            }
            
            if (empty($email) && empty($username_check)) {
                echo json_encode([
                    "success" => true, 
                    "email_exists" => false, 
                    "username_exists" => false,
                    "message" => "Verificación completada"
                ]);
                exit;
            }
            
            echo json_encode([
                "success" => true,
                "email_exists" => $email_exists,
                "username_exists" => $username_exists,
                "message" => "Verificación completada"
            ]);
            exit;
            break;
            
        // --- BÚSQUEDA COMBINADA ---
        case 'search_all':
            $query = $_GET['q'] ?? $_POST['q'] ?? '';
            if (empty($query)) {
                $response['message'] = "Término de búsqueda no proporcionado.";
                break;
            }
            
            $search_term = "%$query%";
            $all_results = [];
            
            $stmt_movies = $pdo->prepare("SELECT *, 'movie' as type FROM movies 
                                         WHERE (title LIKE ? OR synopsis LIKE ? OR genre LIKE ? OR director LIKE ? OR elenco LIKE ?)
                                         AND is_visible = 1 ORDER BY id DESC");
            $stmt_movies->execute([$search_term, $search_term, $search_term, $search_term, $search_term]);
            $movies = $stmt_movies->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($movies as $movie) {
                $all_results[] = $movie;
            }
            
            $stmt_series = $pdo->prepare("SELECT *, 'series' as type FROM series 
                                         WHERE (title LIKE ? OR synopsis LIKE ? OR genre LIKE ? OR creador LIKE ? OR elenco LIKE ?)
                                         AND is_visible = 1 ORDER BY id DESC");
            $stmt_series->execute([$search_term, $search_term, $search_term, $search_term, $search_term]);
            $series = $stmt_series->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($series as $serie) {
                $all_results[] = $serie;
            }
            
            $response['data'] = $all_results;
            $response['success'] = true;
            $response['message'] = count($all_results) . " resultados encontrados";
            break;
            
        // --- RECUPERAR PROGRESO ---
        case 'get_progress':
            $u = $_GET['username'] ?? '';
            $tM = $_GET['title_movie'] ?? '';
            $tS = $_GET['title_serie'] ?? '';

            $stmt = $pdo->prepare("SELECT continuar_movies, minuto_restante FROM video_progres WHERE username = ? AND (title_movie = ? AND title_movie != '' OR title_serie = ? AND title_serie != '') LIMIT 1");
            $stmt->execute([$u, $tM, $tS]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                echo json_encode([
                    "continuar_movies" => $row['continuar_movies'],
                    "minuto_restante" => (int)$row['minuto_restante'],
                    "status" => "success"
                ]);
                exit;
            } else {
                echo json_encode([
                    "continuar_movies" => "00:00:00",
                    "minuto_restante" => 0,
                    "status" => "not_found"
                ]);
                exit;
            }
            break;

        // --- CONTINUAR VIENDO ---
        case 'get_all_progress':
            $username = $_POST['username'] ?? $_GET['username'] ?? '';
            
            if (empty($username)) {
                echo json_encode(["success" => false, "message" => "Username requerido"]);
                exit;
            }
            
            $sql = "SELECT 
                        m.id,
                        m.title,
                        m.synopsis,
                        m.genre,
                        m.year,
                        m.image_url,
                        m.banner_url,
                        m.duration,
                        m.director,
                        m.elenco,
                        m.trailer_link,
                        m.player_link,
                        m.link_download,
                        m.is_visible,
                        vp.username,
                        vp.continuar_movies,
                        vp.minuto_restante,
                        vp.title_movie,
                        vp.title_serie,
                        vp.minuto_restante as progress
                    FROM video_progres vp
                    LEFT JOIN movies m ON vp.title_movie = m.title
                    WHERE vp.username = ? 
                    AND (vp.is_visible = 1 OR vp.is_visible IS NULL)
                    AND vp.title_movie != ''
                    AND vp.title_movie IS NOT NULL
                    AND m.title IS NOT NULL
                    AND m.is_visible = 1
                    ORDER BY vp.id DESC
                    LIMIT 10";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($results && count($results) > 0) {
                echo json_encode($results);
                exit;
            } else {
                echo json_encode([]);
                exit;
            }
            break;

        // --- ELIMINAR PROGRESO ---
        case 'delete_progress':
            $username = $_POST['username'] ?? '';
            $movie_id = $_POST['movie_id'] ?? '';
            
            $stmtTitle = $pdo->prepare("SELECT title FROM movies WHERE id = ?");
            $stmtTitle->execute([$movie_id]);
            $movie = $stmtTitle->fetch(PDO::FETCH_ASSOC);
            
            if (!$movie) {
                echo json_encode(["status" => "error", "message" => "Película no encontrada"]);
                exit;
            }
            
            $stmtDelete = $pdo->prepare("DELETE FROM video_progres WHERE username = ? AND title_movie = ?");
            $stmtDelete->execute([$username, $movie['title']]);
            
            if ($stmtDelete->rowCount() > 0) {
                echo json_encode(["status" => "success", "message" => "Progreso eliminado"]);
                exit;
            } else {
                echo json_encode(["status" => "error", "message" => "No se encontró progreso"]);
                exit;
            }
            break;

        case 'delete_progress_by_title':
            $username = $_POST['username'] ?? '';
            $movie_title = $_POST['movie_title'] ?? '';
            $serie_title = $_POST['serie_title'] ?? '';
            
            if (empty($username)) {
                echo json_encode(["status" => "error", "message" => "Username requerido"]);
                exit;
            }
            
            if (empty($movie_title) && empty($serie_title)) {
                echo json_encode(["status" => "error", "message" => "Se requiere movie_title o serie_title"]);
                exit;
            }
            
            $query = "DELETE FROM video_progres WHERE username = ? AND (";
            $params = [$username];
            
            if (!empty($movie_title)) {
                $query .= "title_movie = ?";
                $params[] = $movie_title;
            }
            
            if (!empty($serie_title)) {
                if (!empty($movie_title)) {
                    $query .= " OR ";
                }
                $query .= "title_serie = ?";
                $params[] = $serie_title;
            }
            
            $query .= ")";
            
            $stmtDelete = $pdo->prepare($query);
            $stmtDelete->execute($params);
            
            if ($stmtDelete->rowCount() > 0) {
                echo json_encode([
                    "status" => "success", 
                    "message" => "Progreso eliminado correctamente",
                    "deleted_rows" => $stmtDelete->rowCount()
                ]);
                exit;
            } else {
                echo json_encode([
                    "status" => "success", 
                    "message" => "No se encontró progreso para eliminar",
                    "deleted_rows" => 0
                ]);
                exit;
            }
            break;

        // --- ACTUALIZAR PROGRESO ---
        case 'update_progress':
            $username       = $_POST['username'] ?? '';
            $title_movie    = $_POST['title_movie'] ?? '';
            $title_serie    = $_POST['title_serie'] ?? '';
            $continuar_mov  = $_POST['continuar_movies'] ?? ''; 
            $minuto         = $_POST['minuto_restante'] ?? 0;
            $is_visible     = $_POST['is_visible'] ?? 1;

            if (empty($username) || (empty($title_movie) && empty($title_serie))) {
                $response['message'] = "Faltan datos obligatorios (username y título).";
            } else {
                $stmtCheck = $pdo->prepare("SELECT id FROM video_progres WHERE username = ? AND (title_movie = ? AND title_movie != '' OR title_serie = ? AND title_serie != '')");
                $stmtCheck->execute([$username, $title_movie, $title_serie]);
                $existing = $stmtCheck->fetch();

                if ($existing) {
                    $stmt = $pdo->prepare("UPDATE video_progres SET continuar_movies = ?, minuto_restante = ?, is_visible = ? WHERE id = ?");
                    $stmt->execute([$continuar_mov, $minuto, $is_visible, $existing['id']]);
                    $response['message'] = "Progreso actualizado.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO video_progres (username, title_movie, title_serie, continuar_movies, minuto_restante, is_visible) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$username, $title_movie, $title_serie, $continuar_mov, $minuto, $is_visible]);
                    $response['message'] = "Progreso guardado.";
                }
                $response['success'] = true;
            }
            break;

        // --- ENDPOINTS PARA video_serie_progres ---
        case 'get_serie_progress':
            $username = $_GET['username'] ?? $_POST['username'] ?? '';
            $title_serie = $_GET['title_serie'] ?? $_POST['title_serie'] ?? '';
            $title_episodio = $_GET['title_episodio'] ?? $_POST['title_episodio'] ?? '';
            
            if (empty($username) || empty($title_serie) || empty($title_episodio)) {
                $response['message'] = "Faltan datos obligatorios (username, title_serie, title_episodio).";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT continuar_episodio, minuto_restante, is_current FROM video_serie_progres 
                                  WHERE username = ? AND title_serie = ? AND title_episodio = ? LIMIT 1");
            $stmt->execute([$username, $title_serie, $title_episodio]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($row) {
                $response['success'] = true;
                $response['data'] = [
                    "continuar_episodio" => $row['continuar_episodio'],
                    "minuto_restante" => (int)$row['minuto_restante'],
                    "is_current" => (int)$row['is_current'],
                    "status" => "found"
                ];
            } else {
                $response['success'] = true;
                $response['data'] = [
                    "continuar_episodio" => "00:00:00",
                    "minuto_restante" => 0,
                    "is_current" => 0,
                    "status" => "not_found"
                ];
            }
            break;
            
        case 'update_serie_progress':
            $username = $_POST['username'] ?? '';
            $title_serie = $_POST['title_serie'] ?? '';
            $title_episodio = $_POST['title_episodio'] ?? '';
            $continuar_episodio = $_POST['continuar_episodio'] ?? '00:00:00';
            $minuto_restante = $_POST['minuto_restante'] ?? 0;
            $is_current = $_POST['is_current'] ?? 1;
            
            if (empty($username) || empty($title_serie) || empty($title_episodio)) {
                $response['message'] = "Faltan datos obligatorios (username, title_serie, title_episodio).";
                break;
            }
            
            if ($is_current == 1) {
                $stmtReset = $pdo->prepare("UPDATE video_serie_progres 
                                         SET is_current = 0, updated_at = NOW() 
                                         WHERE username = ? AND title_serie = ? AND is_current = 1");
                $stmtReset->execute([$username, $title_serie]);
                $response['reset_count'] = $stmtReset->rowCount();
            }
            
            $stmtCheck = $pdo->prepare("SELECT id FROM video_serie_progres 
                                      WHERE username = ? AND title_serie = ? AND title_episodio = ? LIMIT 1");
            $stmtCheck->execute([$username, $title_serie, $title_episodio]);
            $existing = $stmtCheck->fetch();
            
            if ($existing) {
                $stmt = $pdo->prepare("UPDATE video_serie_progres 
                                     SET continuar_episodio = ?, minuto_restante = ?, is_current = ?, updated_at = NOW() 
                                     WHERE id = ?");
                $stmt->execute([$continuar_episodio, $minuto_restante, $is_current, $existing['id']]);
                $response['message'] = "Progreso de episodio actualizado.";
                $response['affected_rows'] = $stmt->rowCount();
                $response['action'] = "updated";
            } else {
                $stmt = $pdo->prepare("INSERT INTO video_serie_progres 
                                     (username, title_serie, title_episodio, continuar_episodio, minuto_restante, is_current, created_at, updated_at) 
                                     VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$username, $title_serie, $title_episodio, $continuar_episodio, $minuto_restante, $is_current]);
                $response['message'] = "Progreso de episodio guardado.";
                $response['inserted_id'] = $pdo->lastInsertId();
                $response['action'] = "inserted";
            }
            
            $response['success'] = true;
            $response['is_current'] = $is_current;
            break;
            
case 'get_all_serie_progress':
    $username = $_GET['username'] ?? $_POST['username'] ?? '';
    
    if (empty($username)) {
        $response['message'] = "Username requerido.";
        break;
    }
    
    $sql = "SELECT 
                vsp.*,
                s.title as serie_title,
                s.image_url as serie_image,
                s.synopsis as serie_synopsis,
                s.genre as serie_genre,
                e.title as episode_title,
                e.season_number,
                e.episode_number,
                e.duration as episode_duration,
                e.player_link as episode_player_link
            FROM video_serie_progres vsp
            LEFT JOIN series s ON vsp.title_serie = s.title
            LEFT JOIN episodes e ON vsp.title_episodio = e.title
            WHERE vsp.username = ? 
            AND (s.is_visible = 1 OR s.is_visible IS NULL)
            AND (e.is_visible = 1 OR e.is_visible IS NULL)
            ORDER BY vsp.updated_at DESC
            LIMIT 20";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);
    $progress = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($progress) {
        $response['success'] = true;
        $response['data'] = $progress;
        $response['count'] = count($progress);
    } else {
        $response['success'] = true;
        $response['data'] = [];
        $response['count'] = 0;
    }
    break;
            
        case 'get_current_serie_episode':
            $username = $_GET['username'] ?? $_POST['username'] ?? '';
            $title_serie = $_GET['title_serie'] ?? $_POST['title_serie'] ?? '';
            
            if (empty($username) || empty($title_serie)) {
                $response['message'] = "Faltan datos obligatorios (username, title_serie).";
                break;
            }
            
            $sql = "SELECT 
                        vsp.*,
                        e.title as episode_full_title,
                        e.season_number,
                        e.episode_number,
                        e.synopsis as episode_synopsis,
                        e.duration as episode_duration,
                        e.player_link as episode_player_link,
                        e.trailer_link as episode_trailer_link,
                        e.image_url as episode_image,
                        s.image_url as serie_image,
                        s.banner_url as serie_banner,
                        s.synopsis as serie_synopsis
                    FROM video_serie_progres vsp
                    LEFT JOIN episodes e ON vsp.title_episodio = e.title
                    LEFT JOIN series s ON vsp.title_serie = s.title
                    WHERE vsp.username = ? 
                    AND vsp.title_serie = ?
                    AND vsp.is_current = 1
                    AND (e.is_visible = 1 OR e.is_visible IS NULL)
                    AND (s.is_visible = 1 OR s.is_visible IS NULL)
                    ORDER BY vsp.updated_at DESC
                    LIMIT 1";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username, $title_serie]);
            $currentEpisode = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($currentEpisode) {
                $response['success'] = true;
                $response['data'] = $currentEpisode;
                $response['message'] = "Episodio actual encontrado.";
            } else {
                $sqlFirstEpisode = "SELECT 
                                        e.*,
                                        s.title as serie_title,
                                        s.image_url as serie_image,
                                        s.banner_url as serie_banner,
                                        '00:00:00' as continuar_episodio,
                                        0 as minuto_restante,
                                        0 as is_current
                                    FROM series s
                                    LEFT JOIN seasons sn ON s.id = sn.series_id AND sn.is_visible = 1
                                    LEFT JOIN episodes e ON sn.id = e.season_id AND e.is_visible = 1
                                    WHERE s.title = ?
                                    AND s.is_visible = 1
                                    ORDER BY sn.season_number ASC, e.episode_number ASC
                                    LIMIT 1";
                
                $stmtFirst = $pdo->prepare($sqlFirstEpisode);
                $stmtFirst->execute([$title_serie]);
                $firstEpisode = $stmtFirst->fetch(PDO::FETCH_ASSOC);
                
                if ($firstEpisode) {
                    $response['success'] = true;
                    $response['data'] = $firstEpisode;
                    $response['message'] = "Primer episodio encontrado (sin progreso previo).";
                } else {
                    $response['success'] = false;
                    $response['message'] = "No se encontró la serie o episodios.";
                }
            }
            break;
            
        case 'delete_serie_progress':
            $username = $_POST['username'] ?? '';
            $title_serie = $_POST['title_serie'] ?? '';
            $title_episodio = $_POST['title_episodio'] ?? '';
            
            if (empty($username) || empty($title_serie) || empty($title_episodio)) {
                $response['message'] = "Faltan datos obligatorios (username, title_serie, title_episodio).";
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM video_serie_progres 
                                  WHERE username = ? AND title_serie = ? AND title_episodio = ?");
            $stmt->execute([$username, $title_serie, $title_episodio]);
            
            if ($stmt->rowCount() > 0) {
                $response['success'] = true;
                $response['message'] = "Progreso de episodio eliminado.";
                $response['affected_rows'] = $stmt->rowCount();
            } else {
                $response['success'] = false;
                $response['message'] = "No se encontró progreso para eliminar.";
            }
            break;
            
        case 'delete_all_serie_progress':
            $username = $_POST['username'] ?? '';
            $title_serie = $_POST['title_serie'] ?? '';
            
            if (empty($username) || empty($title_serie)) {
                $response['message'] = "Faltan datos obligatorios (username, title_serie).";
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM video_serie_progres 
                                  WHERE username = ? AND title_serie = ?");
            $stmt->execute([$username, $title_serie]);
            
            $response['success'] = true;
            $response['message'] = "Todo el progreso de la serie ha sido eliminado.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'mark_episode_completed':
            $username = $_POST['username'] ?? '';
            $title_serie = $_POST['title_serie'] ?? '';
            $title_episodio = $_POST['title_episodio'] ?? '';
            
            if (empty($username) || empty($title_serie) || empty($title_episodio)) {
                $response['message'] = "Faltan datos obligatorios (username, title_serie, title_episodio).";
                break;
            }
            
            $stmt = $pdo->prepare("UPDATE video_serie_progres 
                                 SET continuar_episodio = '00:00:00', minuto_restante = 0, is_current = 0, updated_at = NOW() 
                                 WHERE username = ? AND title_serie = ? AND title_episodio = ?");
            $stmt->execute([$username, $title_serie, $title_episodio]);
            
            $response['success'] = true;
            $response['message'] = "Episodio marcado como completado.";
            $response['affected_rows'] = $stmt->rowCount();
            break;

        // --- FAVORITOS PELÍCULAS ---
        case 'add_favorite':
            $u_id = $_POST['user_id'] ?? '';
            $u_name = $_POST['username'] ?? '';
            $m_title = $_POST['movie_title'] ?? '';
            $m_image = $_POST['movie_image'] ?? '';
            
            $check = $pdo->prepare("SELECT id FROM my_list WHERE username = ? AND movie_title = ?");
            $check->execute([$u_name, $m_title]);
            if ($check->fetch()) {
                $response['success'] = true;
                $response['message'] = "Ya está en favoritos.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO my_list (user_id, username, movie_title, movie_image, is_visible) VALUES (?, ?, ?, ?, 1)");
                $stmt->execute([$u_id, $u_name, $m_title, $m_image]);
                $response['success'] = true;
                $response['message'] = "Agregado correctamente.";
            }
            break;

        case 'delete_favorite':
            $u_name = $_POST['username'] ?? '';
            $m_title = $_POST['movie_title'] ?? '';
            $stmt = $pdo->prepare("DELETE FROM my_list WHERE username = ? AND movie_title = ?");
            $stmt->execute([$u_name, $m_title]);
            $response['success'] = true;
            $response['message'] = "Eliminado de favoritos.";
            break;

        case 'get_favorites':
            $u_name = $_GET['username'] ?? '';
            $stmt = $pdo->prepare("SELECT * FROM my_list WHERE username = ? AND is_visible = 1 ORDER BY id DESC");
            $stmt->execute([$u_name]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;

        // --- FAVORITOS SERIES ---
        case 'add_favorite_series':
            $u_id = $_POST['user_id'] ?? '';
            $u_name = $_POST['username'] ?? '';
            $s_title = $_POST['serie_title'] ?? '';
            $s_image = $_POST['serie_image'] ?? '';
            
            $check = $pdo->prepare("SELECT id FROM my_list_series WHERE username = ? AND serie_title = ?");
            $check->execute([$u_name, $s_title]);
            if ($check->fetch()) {
                $response['success'] = true;
                $response['message'] = "Esta serie ya está en tu lista.";
                break;
            }
            
            $stmt = $pdo->prepare("INSERT INTO my_list_series (user_id, username, serie_title, serie_image, date_added, is_visible) VALUES (?, ?, ?, ?, NOW(), 1)");
            $stmt->execute([$u_id, $u_name, $s_title, $s_image]);
            
            $response['success'] = true;
            $response['message'] = "Serie agregada a tu lista.";
            break;

        case 'delete_favorite_series':
            $u_name = $_POST['username'] ?? '';
            $s_title = $_POST['serie_title'] ?? '';
            
            if (empty($u_name) || empty($s_title)) {
                $response['message'] = "Faltan datos (username o serie_title).";
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM my_list_series WHERE username = ? AND serie_title = ?");
            $stmt->execute([$u_name, $s_title]);
            
            $response['success'] = true;
            $response['message'] = "Serie eliminada de tu lista.";
            break;

        case 'get_favorite_series':
            $u_name = $_GET['username'] ?? $_POST['username'] ?? '';
            
            if (empty($u_name)) {
                $response['message'] = "Username requerido.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM my_list_series WHERE username = ? AND is_visible = 1 ORDER BY date_added DESC");
            $stmt->execute([$u_name]);
            $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($favorites) > 0) {
                $seriesData = [];
                foreach ($favorites as $fav) {
                    $stmtSerie = $pdo->prepare("SELECT * FROM series WHERE title = ? AND is_visible = 1 LIMIT 1");
                    $stmtSerie->execute([$fav['serie_title']]);
                    $serieInfo = $stmtSerie->fetch(PDO::FETCH_ASSOC);
                    
                    if ($serieInfo) {
                        $serieInfo['is_favorite'] = true;
                        $serieInfo['favorite_date'] = $fav['date_added'];
                        $seriesData[] = $serieInfo;
                    } else {
                        $seriesData[] = $fav;
                    }
                }
                $response['data'] = $seriesData;
            } else {
                $response['data'] = [];
            }
            
            $response['success'] = true;
            break;

        case 'check_series_favorite':
            $u_name = $_GET['username'] ?? $_POST['username'] ?? '';
            $s_title = $_GET['serie_title'] ?? $_POST['serie_title'] ?? '';
            
            if (empty($u_name) || empty($s_title)) {
                $response['message'] = "Faltan datos (username o serie_title).";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT id, date_added FROM my_list_series WHERE username = ? AND serie_title = ? AND is_visible = 1 LIMIT 1");
            $stmt->execute([$u_name, $s_title]);
            $favorite = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($favorite) {
                $response['success'] = true;
                $response['is_favorite'] = true;
                $response['date_added'] = $favorite['date_added'];
                $response['message'] = "La serie está en tu lista.";
            } else {
                $response['success'] = true;
                $response['is_favorite'] = false;
                $response['message'] = "La serie no está en tu lista.";
            }
            break;

        // --- OBTENER USUARIO ---
        case 'get_user':
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
            } else {
                $stmt = $pdo->prepare("SELECT id, username, email, photo, pais, estado FROM register WHERE id = ? LIMIT 1");
                $stmt->execute([$id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($user) {
                    $response['success'] = true;
                    $response['data'] = $user; 
                } else {
                    $response['message'] = "Usuario no encontrado.";
                }
            }
            break;

        // --- REGISTRO Y LOGIN ---
        case 'register':
            $u = $_POST['username'] ?? '';
            $e = $_POST['email'] ?? '';
            $p = $_POST['password'] ?? ''; 
            $photo_base64 = $_POST['photo'] ?? '';
            $pais = $_POST['pais'] ?? '';
            $estado = $_POST['estado'] ?? 'activo';

            if (empty($e) || empty($p)) {
                $response['message'] = "Faltan email o contraseña.";
                break;
            }

            $stmt = $pdo->prepare("SELECT * FROM register WHERE email = ? LIMIT 1");
            $stmt->execute([$e]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                if ($p === $user['password']) {
                    $response['success'] = true;
                    $response['message'] = "Login correcto";
                    $response['data'] = [$user];
                } else {
                    $response['message'] = "Contraseña incorrecta.";
                }
            } else if (!empty($u)) {
                $stmtUserCheck = $pdo->prepare("SELECT id FROM register WHERE username = ? LIMIT 1");
                $stmtUserCheck->execute([$u]);
                if ($stmtUserCheck->rowCount() > 0) {
                    $response['message'] = "Este nombre de usuario ya está en uso.";
                    break;
                }
                
                $ruta_para_db = ""; 
                if (!empty($photo_base64)) {
                    $dir = "uploads/";
                    if (!file_exists($dir)) { mkdir($dir, 0777, true); }
                    $nombre_img = "perfil_" . time() . "_" . uniqid() . ".jpg";
                    $ruta_fisica = $dir . $nombre_img;
                    $img_data = str_replace(['data:image/jpeg;base64,', ' '], ['', '+'], $photo_base64);
                    if (file_put_contents($ruta_fisica, base64_decode($img_data))) {
                        $ruta_para_db = "uploads/" . $nombre_img;
                    }
                }
                $stmtIns = $pdo->prepare("INSERT INTO register (username, email, password, photo, pais, estado) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtIns->execute([$u, $e, $p, $ruta_para_db, $pais, $estado]);
                $id = $pdo->lastInsertId();
                $stmtUser = $pdo->query("SELECT * FROM register WHERE id = $id");
                $response['success'] = true;
                $response['message'] = "Usuario registrado con éxito";
                $response['data'] = [$stmtUser->fetch(PDO::FETCH_ASSOC)];
            }
            break;

// --- OBTENER TODOS LOS GÉNEROS ÚNICOS DE PELÍCULAS Y SERIES ---
case 'get_all_genres':
    $genres = [];
    
    // Obtener géneros de movies
    $stmtMovies = $pdo->query("SELECT genre FROM movies WHERE is_visible = 1 AND genre IS NOT NULL AND genre != ''");
    while ($row = $stmtMovies->fetch(PDO::FETCH_ASSOC)) {
        $genreList = array_map('trim', explode(',', $row['genre']));
        foreach ($genreList as $genre) {
            if (!empty($genre)) {
                $genre = ucfirst(strtolower($genre));
                if (!in_array($genre, $genres)) {
                    $genres[] = $genre;
                }
            }
        }
    }
    
    // Obtener géneros de series
    $stmtSeries = $pdo->query("SELECT genre FROM series WHERE is_visible = 1 AND genre IS NOT NULL AND genre != ''");
    while ($row = $stmtSeries->fetch(PDO::FETCH_ASSOC)) {
        $genreList = array_map('trim', explode(',', $row['genre']));
        foreach ($genreList as $genre) {
            if (!empty($genre)) {
                $genre = ucfirst(strtolower($genre));
                if (!in_array($genre, $genres)) {
                    $genres[] = $genre;
                }
            }
        }
    }
    
    // Ordenar alfabéticamente
    sort($genres);
    
    $response['success'] = true;
    $response['data'] = $genres;
    $response['count'] = count($genres);
    $response['message'] = "Géneros obtenidos correctamente";
    break;


        // --- SERIES ---
        case 'get_all_series':
            $stmt = $pdo->prepare("SELECT * FROM series WHERE is_visible = 1 ORDER BY id DESC");
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response['data'] = $data;
            $response['series'] = $data;
            $response['success'] = true;
            break;
            
        case 'get_popular_series':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $sql = "SELECT * FROM series WHERE is_visible = 1 ORDER BY RAND() LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        case 'get_series_by_id':
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID de serie no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM series WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $serie = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($serie) {
                $stmtSeasons = $pdo->prepare("SELECT * FROM seasons WHERE series_id = ? AND is_visible = 1 ORDER BY season_number");
                $stmtSeasons->execute([$id]);
                $seasons = $stmtSeasons->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($seasons as &$season) {
                    $stmtEpisodes = $pdo->prepare("SELECT * FROM episodes WHERE season_id = ? AND is_visible = 1 ORDER BY episode_number");
                    $stmtEpisodes->execute([$season['id']]);
                    $season['episodes'] = $stmtEpisodes->fetchAll(PDO::FETCH_ASSOC);
                }
                
                $serie['seasons'] = $seasons;
                $response['data'] = $serie;
                $response['success'] = true;
            } else {
                $response['message'] = "Serie no encontrada.";
            }
            break;
            
        case 'get_seasons_by_series':
            $series_id = $_GET['series_id'] ?? $_POST['series_id'] ?? '';
            if (empty($series_id)) {
                $response['message'] = "ID de serie no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM seasons WHERE series_id = ? AND is_visible = 1 ORDER BY season_number");
            $stmt->execute([$series_id]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        case 'get_episodes_by_season':
            $season_id = $_GET['season_id'] ?? $_POST['season_id'] ?? '';
            if (empty($season_id)) {
                $response['message'] = "ID de temporada no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM episodes WHERE season_id = ? AND is_visible = 1 ORDER BY episode_number");
            $stmt->execute([$season_id]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        case 'get_episode_by_id':
            $season_id = $_GET['season_id'] ?? $_POST['season_id'] ?? '';
            $episode_number = $_GET['episode_number'] ?? $_POST['episode_number'] ?? '';
            
            if (empty($season_id) || empty($episode_number)) {
                $response['message'] = "Faltan datos (season_id y episode_number).";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM episodes WHERE season_id = ? AND episode_number = ? AND is_visible = 1 LIMIT 1");
            $stmt->execute([$season_id, $episode_number]);
            $episode = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($episode) {
                $stmtSeason = $pdo->prepare("SELECT s.* FROM seasons se 
                                           JOIN series s ON se.series_id = s.id 
                                           WHERE se.id = ?");
                $stmtSeason->execute([$season_id]);
                $serie_info = $stmtSeason->fetch(PDO::FETCH_ASSOC);
                
                $episode['serie_info'] = $serie_info;
                $response['data'] = $episode;
                $response['success'] = true;
            } else {
                $response['message'] = "Episodio no encontrado.";
            }
            break;
            
        case 'search_series':
            $query = $_GET['q'] ?? $_POST['q'] ?? '';
            if (empty($query)) {
                $response['message'] = "Término de búsqueda no proporcionado.";
                break;
            }
            
            $search_term = "%$query%";
            $stmt = $pdo->prepare("SELECT * FROM series WHERE (title LIKE ? OR synopsis LIKE ? OR genre LIKE ? OR elenco LIKE ?) AND is_visible = 1 ORDER BY title");
            $stmt->execute([$search_term, $search_term, $search_term, $search_term]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        case 'get_series_by_genre':
            $genre = $_GET['genre'] ?? $_POST['genre'] ?? '';
            if (empty($genre)) {
                $response['message'] = "Género no proporcionado.";
                break;
            }
            
            $search_genre = "%$genre%";
            $stmt = $pdo->prepare("SELECT * FROM series WHERE genre LIKE ? AND is_visible = 1 ORDER BY title");
            $stmt->execute([$search_genre]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        case 'get_series_progress':
            $username = $_GET['username'] ?? $_POST['username'] ?? '';
            if (empty($username)) {
                $response['message'] = "Username no proporcionado.";
                break;
            }
            
            $sql = "SELECT vp.*, s.title as series_title, s.image_url as series_image 
                    FROM video_progres vp
                    JOIN series s ON vp.title_serie = s.title
                    WHERE vp.username = ? 
                    AND vp.title_serie != ''
                    AND vp.title_serie IS NOT NULL
                    AND (vp.is_visible = 1 OR vp.is_visible IS NULL)
                    AND s.is_visible = 1
                    ORDER BY vp.id DESC
                    LIMIT 10";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
            
        // --- COLECCIONES ---
        case 'get_all_collections':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 20);
            
            $sql = "SELECT * FROM colecciones WHERE is_visible = 1 ORDER BY id DESC LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Colecciones obtenidas correctamente";
            break;
            
        case 'get_collection_by_id':
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM colecciones WHERE id = ? AND is_visible = 1 LIMIT 1");
            $stmt->execute([$id]);
            $collection = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($collection) {
                if ($collection['type'] == 'movie') {
                    $stmtContent = $pdo->prepare("SELECT * FROM movies WHERE title LIKE ? AND is_visible = 1 LIMIT 20");
                    $stmtContent->execute(['%' . $collection['title'] . '%']);
                    $content = $stmtContent->fetchAll(PDO::FETCH_ASSOC);
                    $collection['content'] = $content;
                    $collection['content_count'] = count($content);
                } elseif ($collection['type'] == 'series') {
                    $stmtContent = $pdo->prepare("SELECT * FROM series WHERE title LIKE ? AND is_visible = 1 LIMIT 20");
                    $stmtContent->execute(['%' . $collection['title'] . '%']);
                    $content = $stmtContent->fetchAll(PDO::FETCH_ASSOC);
                    $collection['content'] = $content;
                    $collection['content_count'] = count($content);
                }
                
                $response['data'] = $collection;
                $response['success'] = true;
            } else {
                $response['message'] = "Colección no encontrada.";
            }
            break;
            
        case 'get_collections_by_type':
            $type = $_GET['type'] ?? $_POST['type'] ?? 'movie';
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 10);
            
            if (empty($type)) {
                $response['message'] = "Tipo no proporcionado.";
                break;
            }
            
            $sql = "SELECT * FROM colecciones WHERE type = ? AND is_visible = 1 ORDER BY id DESC LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $type, PDO::PARAM_STR);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Colecciones de tipo '$type' obtenidas correctamente";
            break;
            
        case 'add_collection':
            $titulo_coleccion = $_POST['titulo_coleccion'] ?? '';
            $title = $_POST['title'] ?? '';
            $synopsis = $_POST['synopsis'] ?? '';
            $banner_url = $_POST['banner_url'] ?? '';
            $image_url = $_POST['image_url'] ?? '';
            $image_portada = $_POST['image_portada'] ?? '';
            $year = $_POST['year'] ?? '';
            $type = $_POST['type'] ?? 'movie';
            $is_visible = $_POST['is_visible'] ?? 1;
            
            if (empty($titulo_coleccion) || empty($title)) {
                $response['message'] = "Título de colección y título son requeridos.";
                break;
            }
            
            $stmtCheck = $pdo->prepare("SELECT id FROM colecciones WHERE titulo_coleccion = ? OR title = ?");
            $stmtCheck->execute([$titulo_coleccion, $title]);
            if ($stmtCheck->fetch()) {
                $response['message'] = "Esta colección ya existe.";
                break;
            }
            
            $stmt = $pdo->prepare("INSERT INTO colecciones (titulo_coleccion, title, synopsis, banner_url, image_url, image_portada, year, type, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$titulo_coleccion, $title, $synopsis, $banner_url, $image_url, $image_portada, $year, $type, $is_visible]);
            
            $response['success'] = true;
            $response['message'] = "Colección agregada correctamente.";
            $response['inserted_id'] = $pdo->lastInsertId();
            break;
            
        case 'update_collection':
            $id = $_POST['id'] ?? '';
            $titulo_coleccion = $_POST['titulo_coleccion'] ?? '';
            $title = $_POST['title'] ?? '';
            $synopsis = $_POST['synopsis'] ?? '';
            $banner_url = $_POST['banner_url'] ?? '';
            $image_url = $_POST['image_url'] ?? '';
            $image_portada = $_POST['image_portada'] ?? '';
            $year = $_POST['year'] ?? '';
            $type = $_POST['type'] ?? '';
            $is_visible = $_POST['is_visible'] ?? 1;
            
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $updateFields = [];
            $params = [];
            
            if (!empty($titulo_coleccion)) {
                $updateFields[] = "titulo_coleccion = ?";
                $params[] = $titulo_coleccion;
            }
            if (!empty($title)) {
                $updateFields[] = "title = ?";
                $params[] = $title;
            }
            if (!empty($synopsis)) {
                $updateFields[] = "synopsis = ?";
                $params[] = $synopsis;
            }
            if (!empty($banner_url)) {
                $updateFields[] = "banner_url = ?";
                $params[] = $banner_url;
            }
            if (!empty($image_url)) {
                $updateFields[] = "image_url = ?";
                $params[] = $image_url;
            }
            if (!empty($image_portada)) {
                $updateFields[] = "image_portada = ?";
                $params[] = $image_portada;
            }
            if (!empty($year)) {
                $updateFields[] = "year = ?";
                $params[] = $year;
            }
            if (!empty($type)) {
                $updateFields[] = "type = ?";
                $params[] = $type;
            }
            $updateFields[] = "is_visible = ?";
            $params[] = $is_visible;
            
            $params[] = $id;
            
            if (empty($updateFields)) {
                $response['message'] = "No hay datos para actualizar.";
                break;
            }
            
            $sql = "UPDATE colecciones SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $response['success'] = true;
            $response['message'] = "Colección actualizada correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'delete_collection':
            $id = $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM colecciones WHERE id = ?");
            $stmt->execute([$id]);
            
            $response['success'] = true;
            $response['message'] = "Colección eliminada correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'search_collections':
            $query = $_GET['q'] ?? $_POST['q'] ?? '';
            if (empty($query)) {
                $response['message'] = "Término de búsqueda no proporcionado.";
                break;
            }
            
            $search_term = "%$query%";
            $stmt = $pdo->prepare("SELECT * FROM colecciones WHERE (titulo_coleccion LIKE ? OR title LIKE ? OR synopsis LIKE ? OR type LIKE ?) AND is_visible = 1 ORDER BY id DESC");
            $stmt->execute([$search_term, $search_term, $search_term, $search_term]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Resultados de búsqueda para: " . $query;
            break;
            
        case 'get_popular_collections':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 8);
            
            $sql = "SELECT * FROM colecciones WHERE is_visible = 1 ORDER BY RAND() LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Colecciones populares obtenidas correctamente";
            break;
            
        case 'get_collection_with_content':
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM colecciones WHERE id = ? AND is_visible = 1 LIMIT 1");
            $stmt->execute([$id]);
            $collection = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($collection) {
                if ($collection['type'] == 'movie') {
                    $search_term = '%' . $collection['titulo_coleccion'] . '%';
                    $stmtMovies = $pdo->prepare("SELECT * FROM movies WHERE title LIKE ? AND is_visible = 1 ORDER BY year DESC");
                    $stmtMovies->execute([$search_term]);
                    $movies = $stmtMovies->fetchAll(PDO::FETCH_ASSOC);
                    
                    $collection['content_type'] = 'movies';
                    $collection['content'] = $movies;
                    $collection['content_count'] = count($movies);
                    
                } elseif ($collection['type'] == 'series') {
                    $search_term = '%' . $collection['titulo_coleccion'] . '%';
                    $stmtSeries = $pdo->prepare("SELECT * FROM series WHERE title LIKE ? AND is_visible = 1 ORDER BY year DESC");
                    $stmtSeries->execute([$search_term]);
                    $series = $stmtSeries->fetchAll(PDO::FETCH_ASSOC);
                    
                    $collection['content_type'] = 'series';
                    $collection['content'] = $series;
                    $collection['content_count'] = count($series);
                }
                
                $response['data'] = $collection;
                $response['success'] = true;
                $response['message'] = "Colección con contenido obtenida correctamente";
            } else {
                $response['message'] = "Colección no encontrada.";
            }
            break;

        // ============================================================
        // 🔥🔥🔥 ENDPOINTS DE PUSH NOTIFICATIONS 🔥🔥🔥
        // ============================================================

        // --- REGISTRAR DISPOSITIVO ---
        case 'registerDeviceToken':
            $device_id = $_POST['device_id'] ?? $_GET['device_id'] ?? '';
            $fcm_token = $_POST['fcm_token'] ?? $_GET['fcm_token'] ?? '';
            $estado_check = $_POST['estado_check'] ?? $_GET['estado_check'] ?? 1;
            
            if (empty($device_id)) {
                $response['message'] = "device_id requerido";
                break;
            }
            
            $pdo->exec("CREATE TABLE IF NOT EXISTS dispositivos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                device_id VARCHAR(255) NOT NULL UNIQUE,
                fcm_token TEXT,
                estado_check INT DEFAULT 1,
                fecha_registro DATETIME DEFAULT NOW(),
                ultima_actualizacion DATETIME DEFAULT NOW()
            )");
            
            $sql = "INSERT INTO dispositivos (device_id, fcm_token, estado_check, fecha_registro, ultima_actualizacion) 
                    VALUES (?, ?, ?, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE 
                    fcm_token = VALUES(fcm_token),
                    estado_check = VALUES(estado_check),
                    ultima_actualizacion = NOW()";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$device_id, $fcm_token, $estado_check]);
            
            $response['success'] = true;
            $response['message'] = "✅ Token FCM guardado en BD";
            $response['device_id'] = $device_id;
            break;
            
        // --- REGISTRO COMPLETO CON LOGO ---
        case 'addDeviceNotification':
            $device_id = $_POST['device_id'] ?? $_GET['device_id'] ?? '';
            $fcm_token = $_POST['fcm_token'] ?? $_GET['fcm_token'] ?? '';
            $title = $_POST['title'] ?? 'FilmaxGo';
            $eslogan = $_POST['eslogan'] ?? 'Bienvenido';
            $image_url = $_POST['image_url'] ?? '';
            $type = $_POST['type'] ?? 'sistema';
            $estado_check = $_POST['estado_check'] ?? $_GET['estado_check'] ?? 1;
            
            if (empty($device_id)) {
                $response['message'] = "device_id requerido";
                break;
            }
            
            $pdo->exec("CREATE TABLE IF NOT EXISTS dispositivos_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                device_id VARCHAR(255) NOT NULL,
                title VARCHAR(255),
                eslogan TEXT,
                image_url TEXT,
                type VARCHAR(50),
                estado_check INT DEFAULT 1,
                fecha_registro DATETIME DEFAULT NOW()
            )");
            
            $stmt = $pdo->prepare("INSERT INTO dispositivos_logs (device_id, title, eslogan, image_url, type, estado_check) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$device_id, $title, $eslogan, $image_url, $type, $estado_check]);
            
            $sql = "INSERT INTO dispositivos (device_id, fcm_token, estado_check, fecha_registro, ultima_actualizacion) 
                    VALUES (?, ?, ?, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE 
                    fcm_token = VALUES(fcm_token),
                    estado_check = VALUES(estado_check),
                    ultima_actualizacion = NOW()";
            
            $stmt2 = $pdo->prepare($sql);
            $stmt2->execute([$device_id, $fcm_token, $estado_check]);
            
            $response['success'] = true;
            $response['message'] = "✅ Dispositivo registrado correctamente";
            break;
            
        // --- OBTENER ESTADO DEL DISPOSITIVO ---
        case 'get_device_status':
            $device_id = $_GET['device_id'] ?? $_POST['device_id'] ?? '';
            
            if (empty($device_id)) {
                $response['message'] = "device_id requerido";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT estado_check, ultima_actualizacion FROM dispositivos WHERE device_id = ?");
            $stmt->execute([$device_id]);
            $device = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($device) {
                $response['success'] = true;
                $response['estado_check'] = $device['estado_check'];
                $response['ultima_actualizacion'] = $device['ultima_actualizacion'];
                $response['notificaciones_activas'] = $device['estado_check'];
            } else {
                $response['success'] = true;
                $response['estado_check'] = 1;
                $response['notificaciones_activas'] = 1;
            }
            break;
            
        // --- ACTIVAR/DESACTIVAR NOTIFICACIONES ---
        case 'toggle_device_status':
            $device_id = $_POST['device_id'] ?? $_GET['device_id'] ?? '';
            $estado_check = $_POST['estado_check'] ?? $_GET['estado_check'] ?? 0;
            
            if (empty($device_id)) {
                $response['message'] = "device_id requerido";
                break;
            }
            
            $stmt = $pdo->prepare("UPDATE dispositivos SET estado_check = ?, ultima_actualizacion = NOW() WHERE device_id = ?");
            $stmt->execute([$estado_check, $device_id]);
            
            $status_text = $estado_check == 1 ? "activadas" : "desactivadas";
            $response['success'] = true;
            $response['message'] = "Notificaciones $status_text";
            $response['notificaciones_activas'] = $estado_check;
            break;
            
        // --- OBTENER NOTIFICACIONES NUEVAS ---
        case 'get_new_notifications':
            $last_id = $_GET['last_id'] ?? $_POST['last_id'] ?? 0;
            
            $sql = "SELECT * FROM notificaciones WHERE id > ? AND estado_check = 1 ORDER BY id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$last_id]);
            $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $notificaciones;
            $response['count'] = count($notificaciones);
            $response['last_id'] = !empty($notificaciones) ? $notificaciones[0]['id'] : $last_id;
            break;
            
        // --- ENVIAR PUSH A TODOS LOS DISPOSITIVOS ---
        case 'send_push':
            $titulo = $_POST['titulo'] ?? $_GET['titulo'] ?? 'FilmaxGo';
            $mensaje = $_POST['mensaje'] ?? $_GET['mensaje'] ?? 'Nueva notificación';
            $imagen = $_POST['imagen'] ?? $_GET['imagen'] ?? '';
            $dispositivo_id = $_POST['device_id'] ?? $_GET['device_id'] ?? '';
            
            if (!empty($dispositivo_id)) {
                $stmt = $pdo->prepare("SELECT device_id, fcm_token FROM dispositivos WHERE device_id = ? AND estado_check = 1 AND fcm_token != ''");
                $stmt->execute([$dispositivo_id]);
            } else {
                $stmt = $pdo->prepare("SELECT device_id, fcm_token FROM dispositivos WHERE estado_check = 1 AND fcm_token != ''");
                $stmt->execute();
            }
            
            $dispositivos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $enviados = 0;
            $fallidos = 0;
            
            if (empty($dispositivos)) {
                $response['message'] = "❌ No hay dispositivos activos con token";
                $response['success'] = false;
                break;
            }
            
            foreach ($dispositivos as $device) {
                $fcm_token = $device['fcm_token'];
                if (empty($fcm_token)) continue;
                
                $data = [
                    'to' => $fcm_token,
                    'notification' => [
                        'title' => $titulo,
                        'body' => $mensaje,
                        'sound' => 'default',
                        'badge' => 1,
                        'priority' => 'high'
                    ],
                    'data' => [
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                        'id' => time(),
                        'title' => $titulo,
                        'body' => $mensaje,
                        'image' => $imagen
                    ]
                ];
                
                if (!empty($imagen)) {
                    $data['notification']['image'] = $imagen;
                    $data['data']['image_url'] = $imagen;
                }
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: key=' . $FCM_SERVER_KEY,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                
                $resultado = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($http_code == 200) {
                    $enviados++;
                    
                    $pdo->exec("CREATE TABLE IF NOT EXISTS dispositivos_logs (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        device_id VARCHAR(255) NOT NULL,
                        title VARCHAR(255),
                        eslogan TEXT,
                        image_url TEXT,
                        type VARCHAR(50),
                        estado_check INT DEFAULT 1,
                        fecha_registro DATETIME DEFAULT NOW()
                    )");
                    
                    $stmtLog = $pdo->prepare("INSERT INTO dispositivos_logs (device_id, title, eslogan, image_url, type, estado_check) VALUES (?, ?, ?, ?, 'push', 1)");
                    $stmtLog->execute([$device['device_id'], $titulo, $mensaje, $imagen]);
                } else {
                    $fallidos++;
                }
            }
            
            if ($enviados > 0) {
                $stmtNotif = $pdo->prepare("INSERT INTO notificaciones (title, eslogan, image_url, type, leido, estado_check, fecha_actualizacion) VALUES (?, ?, ?, 'push', 0, 1, NOW())");
                $stmtNotif->execute([$titulo, $mensaje, $imagen]);
                $notificacion_id = $pdo->lastInsertId();
            }
            
            $response['success'] = true;
            $response['message'] = "✅ Push enviados: $enviados, Fallidos: $fallidos";
            $response['enviados'] = $enviados;
            $response['fallidos'] = $fallidos;
            $response['total_dispositivos'] = count($dispositivos);
            $response['notificacion_id'] = $notificacion_id ?? 0;
            break;
            
        // --- ENVIAR PUSH DESDE NOTIFICACIÓN EXISTENTE ---
        case 'send_push_from_notification':
            $notificacion_id = $_POST['id'] ?? $_GET['id'] ?? 0;
            
            if (empty($notificacion_id)) {
                $response['message'] = "ID de notificación requerido";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE id = ?");
            $stmt->execute([$notificacion_id]);
            $notif = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$notif) {
                $response['message'] = "Notificación no encontrada";
                break;
            }
            
            $titulo = $notif['title'];
            $mensaje = $notif['eslogan'];
            $imagen = $notif['image_url'] ?? '';
            
            $stmtD = $pdo->prepare("SELECT device_id, fcm_token FROM dispositivos WHERE estado_check = 1 AND fcm_token != ''");
            $stmtD->execute();
            $dispositivos = $stmtD->fetchAll(PDO::FETCH_ASSOC);
            $enviados = 0;
            $fallidos = 0;
            
            foreach ($dispositivos as $device) {
                $fcm_token = $device['fcm_token'];
                if (empty($fcm_token)) continue;
                
                $data = [
                    'to' => $fcm_token,
                    'notification' => [
                        'title' => $titulo,
                        'body' => $mensaje,
                        'sound' => 'default',
                        'badge' => 1,
                        'priority' => 'high'
                    ],
                    'data' => [
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                        'id' => $notif['id'],
                        'title' => $titulo,
                        'body' => $mensaje,
                        'image' => $imagen
                    ]
                ];
                
                if (!empty($imagen)) {
                    $data['notification']['image'] = $imagen;
                }
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: key=' . $FCM_SERVER_KEY,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                
                $resultado = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($http_code == 200) {
                    $enviados++;
                } else {
                    $fallidos++;
                }
            }
            
            $stmtUpd = $pdo->prepare("UPDATE notificaciones SET fecha_actualizacion = NOW() WHERE id = ?");
            $stmtUpd->execute([$notif['id']]);
            
            $response['success'] = true;
            $response['message'] = "✅ Push reenviados: $enviados, Fallidos: $fallidos";
            $response['enviados'] = $enviados;
            $response['fallidos'] = $fallidos;
            break;
            
        // --- ENVIAR PUSH DE PRUEBA (DIRECTO) ---
        case 'test_push':
            $token = $_POST['token'] ?? $_GET['token'] ?? '';
            
            if (empty($token)) {
                $stmt = $pdo->query("SELECT fcm_token FROM dispositivos WHERE fcm_token != '' LIMIT 1");
                $token = $stmt->fetchColumn();
            }
            
            if (empty($token)) {
                $response['message'] = "❌ No hay tokens disponibles";
                $response['success'] = false;
                break;
            }
            
            $data = [
                'to' => $token,
                'notification' => [
                    'title' => '🔴 PRUEBA DIRECTA',
                    'body' => '🔥 SI VES ESTO, FIREBASE FUNCIONA',
                    'sound' => 'default',
                    'priority' => 'high'
                ]
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: key=' . $FCM_SERVER_KEY,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $result = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            $response['success'] = ($http_code == 200);
            $response['http_code'] = $http_code;
            $response['token_parcial'] = substr($token, 0, 30) . '...';
            $response['firebase_response'] = json_decode($result, true);
            break;

        // --- NOTIFICACIONES ---
        case 'get_all_notifications':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 50);
            $type = $_GET['type'] ?? $_POST['type'] ?? '';
            $estado_check = $_GET['estado_check'] ?? $_POST['estado_check'] ?? '';
            
            $sql = "SELECT * FROM notificaciones WHERE 1=1";
            $params = [];
            
            if (!empty($type)) {
                $sql .= " AND type = ?";
                $params[] = $type;
            }
            
            if ($estado_check !== '') {
                $sql .= " AND estado_check = ?";
                $params[] = $estado_check;
            }
            
            $sql .= " ORDER BY fecha_actualizacion DESC, id DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $pdo->prepare($sql);
            
            $paramIndex = 1;
            foreach ($params as $param) {
                if ($paramIndex == count($params)) {
                    $stmt->bindValue($paramIndex, $param, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($paramIndex, $param);
                }
                $paramIndex++;
            }
            
            $stmt->execute();
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Notificaciones obtenidas correctamente";
            break;
            
        case 'get_notification_by_id':
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $notification = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($notification) {
                $response['data'] = $notification;
                $response['success'] = true;
            } else {
                $response['message'] = "Notificación no encontrada.";
            }
            break;
            
        case 'add_notification':
            $title = $_POST['title'] ?? '';
            $eslogan = $_POST['eslogan'] ?? '';
            $image_url = $_POST['image_url'] ?? '';
            $type = $_POST['type'] ?? 'general';
            $leido = $_POST['leido'] ?? 0;
            $estado_check = $_POST['estado_check'] ?? 1;
            
            if (empty($title)) {
                $response['message'] = "El título es requerido.";
                break;
            }
            
            $stmt = $pdo->prepare("INSERT INTO notificaciones (title, eslogan, image_url, type, leido, estado_check, fecha_actualizacion) 
                                  VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$title, $eslogan, $image_url, $type, $leido, $estado_check]);
            
            $response['success'] = true;
            $response['message'] = "Notificación agregada correctamente.";
            $response['inserted_id'] = $pdo->lastInsertId();
            break;
            
        case 'update_notification':
            $id = $_POST['id'] ?? '';
            $title = $_POST['title'] ?? '';
            $eslogan = $_POST['eslogan'] ?? '';
            $image_url = $_POST['image_url'] ?? '';
            $type = $_POST['type'] ?? '';
            $leido = $_POST['leido'] ?? '';
            $estado_check = $_POST['estado_check'] ?? '';
            
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $updateFields = [];
            $params = [];
            
            if (!empty($title)) {
                $updateFields[] = "title = ?";
                $params[] = $title;
            }
            if (!empty($eslogan)) {
                $updateFields[] = "eslogan = ?";
                $params[] = $eslogan;
            }
            if (!empty($image_url)) {
                $updateFields[] = "image_url = ?";
                $params[] = $image_url;
            }
            if (!empty($type)) {
                $updateFields[] = "type = ?";
                $params[] = $type;
            }
            if ($leido !== '') {
                $updateFields[] = "leido = ?";
                $params[] = $leido;
            }
            if ($estado_check !== '') {
                $updateFields[] = "estado_check = ?";
                $params[] = $estado_check;
            }
            
            $updateFields[] = "fecha_actualizacion = NOW()";
            $params[] = $id;
            
            if (empty($updateFields)) {
                $response['message'] = "No hay datos para actualizar.";
                break;
            }
            
            $sql = "UPDATE notificaciones SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $response['success'] = true;
            $response['message'] = "Notificación actualizada correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'delete_notification':
            $id = $_POST['id'] ?? '';
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM notificaciones WHERE id = ?");
            $stmt->execute([$id]);
            
            $response['success'] = true;
            $response['message'] = "Notificación eliminada correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'mark_notification_read':
            $id = $_POST['id'] ?? $_GET['id'] ?? '';
            
            if (empty($id)) {
                $response['message'] = "ID requerido";
                break;
            }
            
            $stmt = $pdo->prepare("UPDATE notificaciones SET leido = 1, fecha_actualizacion = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            
            $response['success'] = true;
            $response['message'] = "Notificación marcada como leída";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'get_unread_notifications':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 20);
            
            $sql = "SELECT * FROM notificaciones WHERE leido = 0 AND estado_check = 1 ORDER BY fecha_actualizacion DESC, id DESC LIMIT ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['count'] = count($response['data']);
            $response['success'] = true;
            $response['message'] = "Notificaciones no leídas obtenidas correctamente";
            break;
            
        case 'search_notifications':
            $query = $_GET['q'] ?? $_POST['q'] ?? '';
            if (empty($query)) {
                $response['message'] = "Término de búsqueda no proporcionado.";
                break;
            }
            
            $search_term = "%$query%";
            $stmt = $pdo->prepare("SELECT * FROM notificaciones 
                                  WHERE (title LIKE ? OR eslogan LIKE ? OR type LIKE ?) 
                                  ORDER BY fecha_actualizacion DESC, id DESC");
            $stmt->execute([$search_term, $search_term, $search_term]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "Resultados de búsqueda para: " . $query;
            break;
            
        case 'get_notification_count':
            $sql = "SELECT COUNT(*) as unread_count FROM notificaciones WHERE leido = 0 AND estado_check = 1";
            $stmt = $pdo->query($sql);
            $count = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $count;
            $response['message'] = "Contador de notificaciones no leídas";
            break;
            
        case 'mark_all_notifications_read':
            $type = $_POST['type'] ?? '';
            
            $sql = "UPDATE notificaciones SET leido = 1, fecha_actualizacion = NOW() WHERE leido = 0";
            $params = [];
            
            if (!empty($type)) {
                $sql .= " AND type = ?";
                $params[] = $type;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $response['success'] = true;
            $response['message'] = "Todas las notificaciones fueron marcadas como leídas.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'toggle_notification_status':
            $id = $_POST['id'] ?? '';
            $estado_check = $_POST['estado_check'] ?? '';
            
            if (empty($id) || $estado_check === '') {
                $response['message'] = "ID y estado_check son requeridos.";
                break;
            }
            
            $stmt = $pdo->prepare("UPDATE notificaciones SET estado_check = ?, fecha_actualizacion = NOW() WHERE id = ?");
            $stmt->execute([$estado_check, $id]);
            
            $status_text = $estado_check == 1 ? "activada" : "desactivada";
            $response['success'] = true;
            $response['message'] = "Notificación {$status_text} correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;

        // --- TODAS LAS TABLAS ---
        case 'all_tables':
            $tables = ['ad_config', 'colecciones', 'dashboard_colors', 'episodes', 'genres', 'movies', 'my_list', 'my_list_series', 'notificaciones', 'page_name', 'proximos_estrenos', 'seasons', 'series', 'slider', 'subscription_plans', 'tmdb', 'users', 'register', 'video_progres', 'video_serie_progres', 'dispositivos', 'dispositivos_logs'];
            $allData = [];
            foreach ($tables as $table) {
                try {
                    $allData[$table] = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                } catch(Exception $ex) { continue; }
            }
            $response['data'] = $allData;
            $response['success'] = true;
            break;

        case 'send_push_onesignal':
            $id = $_POST['id'] ?? $_GET['id'] ?? 0;
            
            if ($id > 0) {
                $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE id = ? AND estado_check = 1");
                $stmt->execute([$id]);
                $notif = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($notif) {
                    $titulo = $notif['title'];
                    $mensaje = $notif['eslogan'];
                    $imagen = $notif['image_url'] ?? '';
                } else {
                    $response['message'] = "❌ Notificación no encontrada en la tabla";
                    break;
                }
            } else {
                $titulo = $_POST['titulo'] ?? $_GET['titulo'] ?? 'FilmaxGo';
                $mensaje = $_POST['mensaje'] ?? $_GET['mensaje'] ?? 'Nueva notificación';
                $imagen = $_POST['imagen'] ?? $_GET['imagen'] ?? '';
                
                $stmt = $pdo->prepare("INSERT INTO notificaciones (title, eslogan, image_url, type, leido, estado_check, fecha_actualizacion) VALUES (?, ?, ?, 'push', 0, 1, NOW())");
                $stmt->execute([$titulo, $mensaje, $imagen]);
                $id = $pdo->lastInsertId();
            }
            
            $ONESIGNAL_APP_ID = '12871f0d-d452-4eb8-95e6-a5fc21ea6061';
            $ONESIGNAL_API_KEY = 'os_v2_app_ckdr6doukjhlrfpgux6cd2tamhqyo4kglceubgevf55i533wlsxnvdvmeq4d4xtehc4as2bngxzr3ky7dvhbblerizbk5oka37qxumq';
            
            $data = [
                'app_id' => $ONESIGNAL_APP_ID,
                'included_segments' => ['Total Subscriptions'],
                'headings' => ['en' => $titulo],
                'contents' => ['en' => $mensaje],
                'big_picture' => $imagen,
                'data' => [
                    'notification_id' => $id,
                    'title' => $titulo,
                    'body' => $mensaje
                ]
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://onesignal.com/api/v1/notifications');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Basic ' . $ONESIGNAL_API_KEY
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $result = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            $response['success'] = ($http_code == 200);
            $response['http_code'] = $http_code;
            $response['onesignal_response'] = json_decode($result, true);
            $response['notificacion_id'] = $id;
            $response['titulo'] = $titulo;
            $response['mensaje'] = $mensaje;
            break;

        // ============================================================
        // 📋 ENDPOINTS - FOOTER E INFO PANEL
        // ============================================================
        
        case 'get_footer':
            $pdo->exec("CREATE TABLE IF NOT EXISTS footer (
                id INT AUTO_INCREMENT PRIMARY KEY,
                information TEXT,
                facebook_link VARCHAR(255),
                instagram_link VARCHAR(255),
                twitter_link VARCHAR(255),
                youtube_link VARCHAR(255),
                contact_email VARCHAR(255),
                updated_at DATETIME DEFAULT NOW()
            )");
            
            $check = $pdo->query("SELECT COUNT(*) FROM footer")->fetchColumn();
            if ($check == 0) {
                $pdo->exec("INSERT INTO footer (information, facebook_link, instagram_link, twitter_link, youtube_link, contact_email) 
                            VALUES ('FilmaxGo - Tu plataforma de streaming', 'https://facebook.com/filmaxgo', 'https://instagram.com/filmaxgo', 'https://twitter.com/filmaxgo', 'https://youtube.com/filmaxgo', 'contacto@filmaxgo.com')");
            }
            
            $stmt = $pdo->query("SELECT * FROM footer ORDER BY id DESC LIMIT 1");
            $footer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($footer) {
                $response['data'] = $footer;
                $response['success'] = true;
                $response['message'] = "Footer obtenido correctamente";
            } else {
                $response['message'] = "No hay datos de footer";
            }
            break;
            
        case 'update_footer':
            $information = $_POST['information'] ?? '';
            $facebook_link = $_POST['facebook_link'] ?? '';
            $instagram_link = $_POST['instagram_link'] ?? '';
            $twitter_link = $_POST['twitter_link'] ?? '';
            $youtube_link = $_POST['youtube_link'] ?? '';
            $contact_email = $_POST['contact_email'] ?? '';
            
            $pdo->exec("CREATE TABLE IF NOT EXISTS footer (
                id INT AUTO_INCREMENT PRIMARY KEY,
                information TEXT,
                facebook_link VARCHAR(255),
                instagram_link VARCHAR(255),
                twitter_link VARCHAR(255),
                youtube_link VARCHAR(255),
                contact_email VARCHAR(255),
                updated_at DATETIME DEFAULT NOW()
            )");
            
            $pdo->exec("DELETE FROM footer");
            $stmt = $pdo->prepare("INSERT INTO footer (information, facebook_link, instagram_link, twitter_link, youtube_link, contact_email, updated_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$information, $facebook_link, $instagram_link, $twitter_link, $youtube_link, $contact_email]);
            
            $response['success'] = true;
            $response['message'] = "Footer actualizado correctamente";
            break;
            
        case 'get_info_panel':
            $pdo->exec("CREATE TABLE IF NOT EXISTS info_panel (
                id INT AUTO_INCREMENT PRIMARY KEY,
                version VARCHAR(50),
                color VARCHAR(20),
                updated_at DATETIME DEFAULT NOW()
            )");
            
            $check = $pdo->query("SELECT COUNT(*) FROM info_panel")->fetchColumn();
            if ($check == 0) {
                $pdo->exec("INSERT INTO info_panel (version, color) VALUES ('1.0.0', '#e50914')");
            }
            
            $stmt = $pdo->query("SELECT * FROM info_panel ORDER BY id DESC LIMIT 1");
            $info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($info) {
                $response['data'] = $info;
                $response['success'] = true;
                $response['message'] = "Info panel obtenido correctamente";
            } else {
                $response['message'] = "No hay datos de info panel";
            }
            break;
            
        case 'update_info_panel':
            $version = $_POST['version'] ?? '1.0.0';
            $color = $_POST['color'] ?? '#e50914';
            
            $pdo->exec("CREATE TABLE IF NOT EXISTS info_panel (
                id INT AUTO_INCREMENT PRIMARY KEY,
                version VARCHAR(50),
                color VARCHAR(20),
                updated_at DATETIME DEFAULT NOW()
            )");
            
            $pdo->exec("DELETE FROM info_panel");
            $stmt = $pdo->prepare("INSERT INTO info_panel (version, color, updated_at) VALUES (?, ?, NOW())");
            $stmt->execute([$version, $color]);
            
            $response['success'] = true;
            $response['message'] = "Info panel actualizado correctamente";
            break;

        // ============================================================
        // 📋 ENDPOINTS DE SUGERENCIAS - CORREGIDOS 100% FUNCIONALES
        // ============================================================
        
case 'add_sugerencia':
    $username = $_POST['username'] ?? '';
    $title = $_POST['title'] ?? '';
    $image_url = $_POST['image_url'] ?? '';
    $year = $_POST['year'] ?? '';
    $type = $_POST['type'] ?? 'movie';
    
    if (empty($username) || empty($title)) {
        $response['message'] = "Usuario y título son requeridos.";
        break;
    }
    
    try {
        // 1️⃣ VERIFICAR SI YA EXISTE Y QUIÉN LO SUGIRIÓ
        $check = $pdo->prepare("SELECT username FROM sugerencias WHERE title = ? AND type = ? LIMIT 1");
        $check->execute([$title, $type]);
        $dueno = $check->fetch(PDO::FETCH_ASSOC);
        
        if ($dueno) {
            if ($dueno['username'] === $username) {
                $response['success'] = false;
                $response['message'] = "✅ Ya sugeriste esta " . ($type == 'movie' ? 'película' : 'serie') . " anteriormente.";
            } else {
                $response['success'] = false;
                $response['message'] = "👥 Esta " . ($type == 'movie' ? 'película' : 'serie') . " ya fue sugerida por @" . $dueno['username'] . ".";
            }
            break;
        }
        
        // 2️⃣ SI NO EXISTE, INSERTAR
        $sql = "INSERT INTO sugerencias (username, title, image_url, year, type) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username, $title, $image_url, $year, $type]);
        
        $response['success'] = true;
        $response['message'] = "🎉 ¡Sugerencia enviada! Gracias por colaborar.";
        $response['inserted_id'] = $pdo->lastInsertId();
        
    } catch (PDOException $e) {
        // 3️⃣ SI FALLA EL INSERT POR EL ÍNDICE ÚNICO (ERROR 1062)
        if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate entry') !== false) {
            
            // BUSCAR QUIÉN LO SUGIRIÓ
            $stmt = $pdo->prepare("SELECT username FROM sugerencias WHERE title = ? AND type = ? LIMIT 1");
            $stmt->execute([$title, $type]);
            $dueno = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($dueno) {
                if ($dueno['username'] === $username) {
                    $response['success'] = false;
                    $response['message'] = "✅ Ya sugeriste esta " . ($type == 'movie' ? 'película' : 'serie') . " anteriormente.";
                } else {
                    $response['success'] = false;
                    $response['message'] = "👥 Esta " . ($type == 'movie' ? 'película' : 'serie') . " ya fue sugerida por @" . $dueno['username'] . ".";
                }
            } else {
                $response['success'] = false;
                $response['message'] = "⚠️ Esta " . ($type == 'movie' ? 'película' : 'serie') . " ya fue sugerida.";
            }
        } else {
            $response['message'] = "Error de base de datos: " . $e->getMessage();
        }
    }
    break;        case 'get_sugerencias':
            $username = $_GET['username'] ?? $_POST['username'] ?? '';
            
            try {
                if (!empty($username)) {
                    $stmt = $pdo->prepare("SELECT id, username, title, image_url, year, type FROM sugerencias WHERE username = ? ORDER BY id DESC");
                    $stmt->execute([$username]);
                } else {
                    $stmt = $pdo->query("SELECT id, username, title, image_url, year, type FROM sugerencias ORDER BY id DESC");
                }
                
                $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response['success'] = true;
                $response['message'] = "Sugerencias obtenidas correctamente.";
                
            } catch (PDOException $e) {
                $response['message'] = "Error de base de datos: " . $e->getMessage();
            }
            break;
            
        case 'delete_sugerencia':
            $id = $_POST['id'] ?? '';
            
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            try {
                $stmt = $pdo->prepare("DELETE FROM sugerencias WHERE id = ?");
                $stmt->execute([$id]);
                
                $response['success'] = true;
                $response['message'] = "Sugerencia eliminada correctamente.";
                $response['affected_rows'] = $stmt->rowCount();
                
            } catch (PDOException $e) {
                $response['message'] = "Error de base de datos: " . $e->getMessage();
            }
            break;
        
        // ============================================================
        // 🔑 ENDPOINTS DE API KEYS
        // ============================================================
        
        case 'validate_api_key':
            $api_key = $_GET['api_key'] ?? $_POST['api_key'] ?? '';
            
            if (empty($api_key)) {
                $response['message'] = "API Key requerida.";
                break;
            }
            
            $stmt = $pdo->prepare("SELECT id, active FROM api_keys WHERE api_key = ? AND active = 1 LIMIT 1");
            $stmt->execute([$api_key]);
            $key = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($key) {
                $pdo->prepare("UPDATE api_keys SET last_used = NOW() WHERE id = ?")->execute([$key['id']]);
                
                $response['success'] = true;
                $response['valid'] = true;
                $response['message'] = "API Key válida.";
            } else {
                $response['success'] = true;
                $response['valid'] = false;
                $response['message'] = "API Key inválida o inactiva.";
            }
            break;
            
        case 'generate_api_key':
            $api_key = 'FMAX_' . bin2hex(random_bytes(16));
            $active = $_POST['active'] ?? 1;
            
            $stmt = $pdo->prepare("INSERT INTO api_keys (api_key, active) VALUES (?, ?)");
            $stmt->execute([$api_key, $active]);
            
            $response['success'] = true;
            $response['api_key'] = $api_key;
            $response['message'] = "API Key generada correctamente.";
            $response['inserted_id'] = $pdo->lastInsertId();
            break;
            
        case 'get_api_keys':
            $stmt = $pdo->query("SELECT id, api_key, active, created_at, last_used FROM api_keys ORDER BY id DESC");
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['message'] = "API Keys obtenidas correctamente.";
            break;
            
        case 'toggle_api_key':
            $id = $_POST['id'] ?? '';
            $active = $_POST['active'] ?? 0;
            
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("UPDATE api_keys SET active = ? WHERE id = ?");
            $stmt->execute([$active, $id]);
            
            $status = $active == 1 ? "activada" : "desactivada";
            $response['success'] = true;
            $response['message'] = "API Key {$status} correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;
            
        case 'delete_api_key':
            $id = $_POST['id'] ?? '';
            
            if (empty($id)) {
                $response['message'] = "ID no proporcionado.";
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM api_keys WHERE id = ?");
            $stmt->execute([$id]);
            
            $response['success'] = true;
            $response['message'] = "API Key eliminada correctamente.";
            $response['affected_rows'] = $stmt->rowCount();
            break;

        // ============================================================
        // 🔚 DEFAULT
        // ============================================================
        


// ============================================================
// 📅 ENDPOINTS - PRÓXIMOS ESTRENOS
// ============================================================

case 'get_proximos_estrenos':
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 20);
    $tipo = $_GET['tipo'] ?? $_POST['tipo'] ?? '';
    
    $sql = "SELECT * FROM proximos_estrenos WHERE is_visible = 1";
    $params = [];
    
    if (!empty($tipo)) {
        $sql .= " AND tipo = ?";
        $params[] = $tipo;
    }
    
    $sql .= " ORDER BY release_date ASC, id DESC LIMIT ?";
    $params[] = $limit;
    
    $stmt = $pdo->prepare($sql);
    
    $paramIndex = 1;
    foreach ($params as $param) {
        if ($paramIndex == count($params)) {
            $stmt->bindValue($paramIndex, $param, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($paramIndex, $param);
        }
        $paramIndex++;
    }
    
    $stmt->execute();
    $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['success'] = true;
    $response['message'] = "Próximos estrenos obtenidos correctamente";
    break;
    
case 'get_proximo_estreno_by_id':
    $id = $_GET['id'] ?? $_POST['id'] ?? '';
    if (empty($id)) {
        $response['message'] = "ID no proporcionado.";
        break;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM proximos_estrenos WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $estreno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($estreno) {
        $response['data'] = $estreno;
        $response['success'] = true;
    } else {
        $response['message'] = "Próximo estreno no encontrado.";
    }
    break;
    
case 'add_proximo_estreno':
    $title = $_POST['title'] ?? '';
    $image_url = $_POST['image_url'] ?? '';
    $year = $_POST['year'] ?? '';
    $genre = $_POST['genre'] ?? '';
    $tipo = $_POST['tipo'] ?? 'movie';
    $release_date = $_POST['release_date'] ?? '';
    $is_visible = $_POST['is_visible'] ?? 1;
    
    if (empty($title) || empty($release_date)) {
        $response['message'] = "Título y fecha de estreno son requeridos.";
        break;
    }
    
    // Verificar si ya existe
    $stmtCheck = $pdo->prepare("SELECT id FROM proximos_estrenos WHERE title = ? AND year = ?");
    $stmtCheck->execute([$title, $year]);
    if ($stmtCheck->fetch()) {
        $response['message'] = "Este próximo estreno ya existe.";
        break;
    }
    
    $stmt = $pdo->prepare("INSERT INTO proximos_estrenos (title, image_url, year, genre, tipo, release_date, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $image_url, $year, $genre, $tipo, $release_date, $is_visible]);
    
    $response['success'] = true;
    $response['message'] = "Próximo estreno agregado correctamente.";
    $response['inserted_id'] = $pdo->lastInsertId();
    break;
    
case 'update_proximo_estreno':
    $id = $_POST['id'] ?? '';
    $title = $_POST['title'] ?? '';
    $image_url = $_POST['image_url'] ?? '';
    $year = $_POST['year'] ?? '';
    $genre = $_POST['genre'] ?? '';
    $tipo = $_POST['tipo'] ?? '';
    $release_date = $_POST['release_date'] ?? '';
    $is_visible = $_POST['is_visible'] ?? 1;
    
    if (empty($id)) {
        $response['message'] = "ID no proporcionado.";
        break;
    }
    
    $updateFields = [];
    $params = [];
    
    if (!empty($title)) {
        $updateFields[] = "title = ?";
        $params[] = $title;
    }
    if (!empty($image_url)) {
        $updateFields[] = "image_url = ?";
        $params[] = $image_url;
    }
    if (!empty($year)) {
        $updateFields[] = "year = ?";
        $params[] = $year;
    }
    if (!empty($genre)) {
        $updateFields[] = "genre = ?";
        $params[] = $genre;
    }
    if (!empty($tipo)) {
        $updateFields[] = "tipo = ?";
        $params[] = $tipo;
    }
    if (!empty($release_date)) {
        $updateFields[] = "release_date = ?";
        $params[] = $release_date;
    }
    
    $updateFields[] = "is_visible = ?";
    $params[] = $is_visible;
    $params[] = $id;
    
    if (count($updateFields) <= 1) {
        $response['message'] = "No hay datos para actualizar.";
        break;
    }
    
    $sql = "UPDATE proximos_estrenos SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $response['success'] = true;
    $response['message'] = "Próximo estreno actualizado correctamente.";
    $response['affected_rows'] = $stmt->rowCount();
    break;
    
case 'delete_proximo_estreno':
    $id = $_POST['id'] ?? '';
    if (empty($id)) {
        $response['message'] = "ID no proporcionado.";
        break;
    }
    
    $stmt = $pdo->prepare("DELETE FROM proximos_estrenos WHERE id = ?");
    $stmt->execute([$id]);
    
    $response['success'] = true;
    $response['message'] = "Próximo estreno eliminado correctamente.";
    $response['affected_rows'] = $stmt->rowCount();
    break;
    
case 'search_proximos_estrenos':
    $query = $_GET['q'] ?? $_POST['q'] ?? '';
    if (empty($query)) {
        $response['message'] = "Término de búsqueda no proporcionado.";
        break;
    }
    
    $search_term = "%$query%";
    $stmt = $pdo->prepare("SELECT * FROM proximos_estrenos WHERE (title LIKE ? OR genre LIKE ? OR tipo LIKE ?) AND is_visible = 1 ORDER BY release_date ASC");
    $stmt->execute([$search_term, $search_term, $search_term]);
    $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['success'] = true;
    $response['message'] = "Resultados de búsqueda para: " . $query;
    break;
    
case 'get_proximos_estrenos_by_tipo':
    $tipo = $_GET['tipo'] ?? $_POST['tipo'] ?? 'movie';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 10);
    
    if (empty($tipo)) {
        $response['message'] = "Tipo no proporcionado.";
        break;
    }
    
    $sql = "SELECT * FROM proximos_estrenos WHERE tipo = ? AND is_visible = 1 ORDER BY release_date ASC LIMIT ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $tipo, PDO::PARAM_STR);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['success'] = true;
    $response['message'] = "Próximos estrenos de tipo '$tipo' obtenidos correctamente";
    break;
    
case 'get_upcoming_releases':
    $days = isset($_GET['days']) ? (int)$_GET['days'] : (isset($_POST['days']) ? (int)$_POST['days'] : 30);
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($_POST['limit']) ? (int)$_POST['limit'] : 20);
    
    $sql = "SELECT * FROM proximos_estrenos 
            WHERE is_visible = 1 
            AND release_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            ORDER BY release_date ASC
            LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $days, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['success'] = true;
    $response['message'] = "Próximos estrenos en los próximos $days días obtenidos correctamente";
    break;
    
case 'toggle_proximo_estreno_visibility':
    $id = $_POST['id'] ?? '';
    $is_visible = $_POST['is_visible'] ?? 0;
    
    if (empty($id)) {
        $response['message'] = "ID no proporcionado.";
        break;
    }
    
    $stmt = $pdo->prepare("UPDATE proximos_estrenos SET is_visible = ? WHERE id = ?");
    $stmt->execute([$is_visible, $id]);
    
    $status = $is_visible == 1 ? "visible" : "oculto";
    $response['success'] = true;
    $response['message'] = "Próximo estreno ahora está $status.";
    $response['affected_rows'] = $stmt->rowCount();
    break;
        default:
            $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$action]);
            if ($stmt->rowCount() > 0) {
                $query = $pdo->query("SELECT * FROM `$action` ORDER BY id DESC");
                $response['data'] = $query->fetchAll(PDO::FETCH_ASSOC);
                $response['success'] = true;
                $response['message'] = "Datos de la tabla '$action' obtenidos correctamente";
            } else {
                $response['message'] = "Acción '$action' no reconocida.";
            }
            break;
    }

} catch (PDOException $e) {
    $response['message'] = "Error de base de datos: " . $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>