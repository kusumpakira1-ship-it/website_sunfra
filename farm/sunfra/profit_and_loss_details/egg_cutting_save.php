<?php 
header('Content-Type: application/json');
 
$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");
 
if ($mysqli->connect_error) {
    die(json_encode([
        "status" => "error",
        "message" => "❌ DB Connection failed: " . $mysqli->connect_error
    ]));
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';
    $client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : 0;

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0 || $client_id <= 0) {
            echo json_encode([
                "status" => "error",
                "message" => "❌ Invalid delete request"
            ]);
            exit;
        }

        $stmt = $mysqli->prepare("DELETE FROM egg_cutting_price WHERE id = ? AND client_id = ?");
        $stmt->bind_param("ii", $id, $client_id);
        $stmt->execute();

        echo json_encode([
            "status" => "success",
            "message" => "✅ Deleted successfully"
        ]);
        exit;
    }

    if ($action === 'bulk_update') {
        $ids = $_POST['bulk_ids'] ?? [];
        $sheadNames = $_POST['bulk_shead_names'] ?? [];
        $cuttingPrices = $_POST['bulk_cutting_prices'] ?? [];

        if (!is_array($ids) || !is_array($sheadNames) || !is_array($cuttingPrices)) {
            echo json_encode([
                "status" => "error",
                "message" => "❌ Invalid bulk data"
            ]);
            exit;
        }

        if (count($ids) === 0 || count($ids) !== count($sheadNames) || count($ids) !== count($cuttingPrices)) {
            echo json_encode([
                "status" => "error",
                "message" => "❌ Bulk data is incomplete"
            ]);
            exit;
        }

        $cleanNames = [];
        foreach ($sheadNames as $index => $name) {
            $cleanName = trim((string)$name);
            if ($cleanName === '') {
                echo json_encode([
                    "status" => "error",
                    "message" => "❌ Shead name cannot be empty"
                ]);
                exit;
            }

            $lowerName = strtolower($cleanName);
            if (in_array($lowerName, $cleanNames, true)) {
                echo json_encode([
                    "status" => "error",
                    "message" => "❌ Duplicate shead name found in bulk update"
                ]);
                exit;
            }
            $cleanNames[] = $lowerName;
        }

        $mysqli->begin_transaction();
        try {
            $stmt = $mysqli->prepare("UPDATE egg_cutting_price SET shead_name = ?, cutting_price = ? WHERE id = ? AND client_id = ?");
            foreach ($ids as $index => $idValue) {
                $id = intval($idValue);
                $shead_name = trim((string)$sheadNames[$index]);
                $cutting_price = floatval($cuttingPrices[$index]);

                if ($id <= 0) {
                    throw new Exception("Invalid record id in bulk update");
                }

                $stmt->bind_param("sdii", $shead_name, $cutting_price, $id, $client_id);
                $stmt->execute();
            }

            $mysqli->commit();
            echo json_encode([
                "status" => "success",
                "message" => "✅ All entries updated successfully"
            ]);
        } catch (Throwable $e) {
            $mysqli->rollback();
            echo json_encode([
                "status" => "error",
                "message" => "❌ Bulk update failed: " . $e->getMessage()
            ]);
        }
        exit;
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $shead_name = trim($_POST['shead_name'] ?? '');
    $cutting_price = floatval($_POST['cutting_price'] ?? 0);

    if ($shead_name === '') {
        echo json_encode([
            "status" => "error",
            "message" => "❌ Shead name is required"
        ]);
        exit;
    }
    
    if ($id > 0) {
        $check = $mysqli->prepare("SELECT id FROM egg_cutting_price WHERE shead_name = ? AND client_id = ? AND id <> ?");
        $check->bind_param("sii", $shead_name, $client_id, $id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            echo json_encode([
                "status" => "error",
                "message" => "❌ This shead name already exists"
            ]);
            exit;
        }

        $stmt = $mysqli->prepare("UPDATE egg_cutting_price SET shead_name = ?, cutting_price = ? WHERE id = ? AND client_id = ?");
        $stmt->bind_param("sdii", $shead_name, $cutting_price, $id, $client_id);
        $stmt->execute();
 
        echo json_encode([
            "status" => "success",
            "message" => "✅ Updated successfully"
        ]);
    } else {
        $check = $mysqli->prepare("SELECT id FROM egg_cutting_price WHERE shead_name = ? AND client_id = ?");
        $check->bind_param("si", $shead_name, $client_id);
        $check->execute();
        $check->store_result();
 
        if ($check->num_rows > 0) {
            echo json_encode([
                "status" => "error",
                "message" => "❌ Already exists"
            ]);
        } else {
            $stmt = $mysqli->prepare("INSERT INTO egg_cutting_price (shead_name, cutting_price, client_id) VALUES (?, ?, ?)");
            $stmt->bind_param("sdi", $shead_name, $cutting_price, $client_id);
            $stmt->execute();
 
            echo json_encode([
                "status" => "success",
                "message" => "✅ Inserted successfully"
            ]);
        }
    }
} else {
    echo json_encode([
        "status" => "error",
        "message" => "❌ Invalid request method"
    ]);
}
?>
