<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once('./classes/CategoryRepository.php');
require_once('./classes/CppOperatorRepository.php');
require_once('./classes/ParameterRepository.php');
require_once('./classes/OperatorParameterRepository.php');
require_once('./classes/FileUpload.php');

if (isset($_REQUEST['resource'])) {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=cpp_reference;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if ($_REQUEST['resource'] == 'categories') {
        $catRepo = new CategoryRepository($pdo);
        $catRepo->getAllFromDatabase();

        if ($_SERVER['REQUEST_METHOD'] == 'GET') {
            if (isset($_GET['id'])) {
                $result = $catRepo->getDataAsJSONById($_GET['id']);
                if ($result == "null") {
                    http_response_code(404);
                    echo '{"error":"Not found"}';
                } else {
                    echo $result;
                }
            } else {
                echo $catRepo->getDataAsJSON();
            }
        } else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $raw = file_get_contents('php://input'); 
            $data = json_decode($raw, true);
            $lastId = $catRepo->insertIntoDatabase(['name' => trim($data['name'] ?? '')]);
            http_response_code(201);
            echo '{"status":"success","id":'.$lastId.'}';
        } else if ($_SERVER['REQUEST_METHOD'] == 'DELETE') {
            if (isset($_REQUEST['id'])) {
                $catRepo->deleteFromDatabase($_REQUEST['id']);
                http_response_code(202);
                echo '{"status":"success","id":'.$_REQUEST['id'].'}';
            } else {
                http_response_code(400);
                echo '{"error":"ID parameter is missing"}';
            }
        } else if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
            if (isset($_REQUEST['id'])) {
                $raw = file_get_contents('php://input'); 
                $data = json_decode($raw, true);
                $data['id'] = $_REQUEST['id'];
                $catRepo->updateInDatabaseById($data);
                http_response_code(202);
                echo '{"status":"success","id":'.$_REQUEST['id'].'}';
            } else {
                http_response_code(400);
                echo '{"error":"ID parameter is missing"}';
            }
        }
    } else if ($_REQUEST['resource'] == 'parameters') {
        $paramRepo = new ParameterRepository($pdo);
        $paramRepo->getAllFromDatabase();

        if ($_SERVER['REQUEST_METHOD'] == 'GET') {
            if (isset($_GET['id'])) {
                $result = $paramRepo->getDataAsJSONById($_GET['id']);
                if ($result == "null") {
                    http_response_code(404);
                    echo '{"error":"Not found"}';
                } else {
                    echo $result;
                }
            } else {
                echo $paramRepo->getDataAsJSON();
            }
        } else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $raw = file_get_contents('php://input'); 
            $data = json_decode($raw, true);
            $lastId = $paramRepo->insertIntoDatabase([
                'name' => trim($data['name'] ?? ''),
                'units' => trim($data['units'] ?? '')
            ]);
            http_response_code(201);
            echo '{"status":"success","id":'.$lastId.'}';
        } else if ($_SERVER['REQUEST_METHOD'] == 'DELETE') {
            if (isset($_REQUEST['id'])) {
                $paramRepo->deleteFromDatabase($_REQUEST['id']);
                http_response_code(202);
                echo '{"status":"success","id":'.$_REQUEST['id'].'}';
            } else {
                http_response_code(400);
                echo '{"error":"ID parameter is missing"}';
            }
        } else if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
            if (isset($_REQUEST['id'])) {
                $raw = file_get_contents('php://input'); 
                $data = json_decode($raw, true);
                $data['id'] = $_REQUEST['id'];
                $paramRepo->updateInDatabaseById($data);
                http_response_code(202);
                echo '{"status":"success","id":'.$_REQUEST['id'].'}';
            } else {
                http_response_code(400);
                echo '{"error":"ID parameter is missing"}';
            }
        }
    } else if ($_REQUEST['resource'] == 'operators') {
        $opRepo = new CppOperatorRepository($pdo);
        $opRepo->getAllFromDatabase();
        $catRepo = new CategoryRepository($pdo);
        $catRepo->getAllFromDatabase();
        $parRepo = new ParameterRepository($pdo);
        $parRepo->getAllFromDatabase();
        $parameters = $parRepo->getDataAsArray();
        $opParamRepo = new OperatorParameterRepository($pdo);

        if ($_SERVER['REQUEST_METHOD'] == 'GET') {
            if (isset($_GET['id'])) {
                $result = $opRepo->getDataAsJSONById($_GET['id'], $catRepo, $opParamRepo);
                if ($result == "null") {
                    http_response_code(404);
                    echo '{"error":"Not found"}';
                } else {
                    echo $result;
                }
            } else {
                echo $opRepo->getDataAsJSON($catRepo, $opParamRepo);
            }
        } else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $raw = file_get_contents('php://input'); 
            $data = json_decode($raw, true);
            $lastId = $opRepo->insertIntoDatabase($data);

            foreach ($parameters as $parameter) {
                if (isset($data['parameter_' . $parameter['id']]) && $data['parameter_' . $parameter['id']] !== '') {
                    $opParamRepo->insertIntoDatabase([
                        'parameterId' => $parameter['id'],
                        'operatorId' => $lastId,
                        'value' => $data['parameter_' . $parameter['id']]
                    ]);
                }
            }
            http_response_code(201);
            echo '{"status":"success","id":'.$lastId.'}';
        } else if ($_SERVER['REQUEST_METHOD'] == 'DELETE') {
            if (isset($_REQUEST['id'])) {
                $opRepo->deleteFromDatabase($_REQUEST['id']);
                http_response_code(202);
                echo '{"status":"success","id":'.$_REQUEST['id'].'}';
            } else {
                http_response_code(400);
                echo '{"error":"ID parameter is missing"}';
            }
        } else if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
            if (isset($_REQUEST['id'])) {
                $raw = file_get_contents('php://input'); 
                $data = json_decode($raw, true);
                $data['id'] = $_REQUEST['id'];
                $opRepo->updateInDatabaseById($data);

                foreach ($parameters as $parameter) {
                    if (isset($data['parameter_' . $parameter['id']]) && $data['parameter_' . $parameter['id']] !== '') {
                        $opParamRepo->upsertParameter([
                            'operatorId' => $data['id'],
                            'parameterId' => $parameter['id'],
                            'value' => $data['parameter_' . $parameter['id']]
                        ]);
                    }
                }
                if (!empty($data['photo'])) {
                    $opRepo->updateInDatabasePhotoById($_REQUEST['id'], $data['photo']);
                }
                http_response_code(202);
                echo '{"status":"success","id":'.$_REQUEST['id'].'}';
            } else {
                http_response_code(400);
                echo '{"error":"ID parameter is missing"}';
            }
        }
    } else if ($_REQUEST['resource'] == 'opfiles') {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $file = new FileUpload();
        $target_file = $file->upload();
        if ($target_file) {
            http_response_code(201);
            echo json_encode(['status' => 'success', 'path' => $target_file], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Помилка завантаження файлу'], JSON_UNESCAPED_UNICODE);
        }
    }
}
} else {
    http_response_code(400);
    echo '{"error":"Entity is required"}';
}
?>