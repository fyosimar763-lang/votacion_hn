<?php
session_start();
// Incluir el archivo de conexión a la base de datos
include 'db.php';

// Verificar si la solicitud es un POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger y sanear los datos del formulario
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $dni = $_POST['dni'] ?? '';
    $departamento = $_POST['departamento'] ?? '';
    $genero = $_POST['genero'] ?? '';
    $id_candidato = $_POST['candidato'] ?? '';

    // Establecer la zona horaria y la fecha de registro
    date_default_timezone_set('America/Tegucigalpa');
    $fecha_registro = date("Y-m-d H:i:s");

    // Validar que todos los campos requeridos estén llenos
    if (empty($nombre) || empty($apellido) || empty($dni) || empty($id_candidato)) {
        echo "❌ Faltan campos obligatorios.";
        exit;
    }

    // Combina el nombre y apellido para el campo 'nombre_completo'
    $nombre_completo = $nombre . ' ' . $apellido;

    // Preparar la consulta para insertar los datos en la tabla 'votos'
    $sql_insert = "INSERT INTO votos (nombre_completo, dni, departamento, genero, candidato_votado_id, fecha_voto) VALUES (?, ?, ?, ?, ?, ?)";
    
    // Verificamos si la preparación de la consulta de inserción fue exitosa
    if ($stmt_insert = $conn->prepare($sql_insert)) {
        $stmt_insert->bind_param("ssssis", $nombre_completo, $dni, $departamento, $genero, $id_candidato, $fecha_registro);
        
        // Ahora, ejecutamos la consulta y manejamos el resultado
        if ($stmt_insert->execute()) {
            // Si la operación es exitosa:
            $_SESSION['voto_datos'] = [
                'nombre' => $nombre,
                'apellido' => $apellido,
                'dni' => $dni,
                'departamento' => $departamento,
                'genero' => $genero,
                'candidato' => $id_candidato
            ];
            header("Location: exito.php");
            exit();
        } else {
            // Si la ejecución de la consulta falla
            echo "❌ Error al guardar el voto: " . $stmt_insert->error;
        }
        $stmt_insert->close();
    } else {
        // Si la preparación de la consulta de inserción falla
        echo "❌ Error en la preparación de la consulta de inserción: " . $conn->error;
    }
}
$conn->close();
?>