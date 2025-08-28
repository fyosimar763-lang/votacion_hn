<?php
session_start();

// Incluir el archivo de conexión a la base de datos
include 'db.php';

// Array para mapear IDs de candidatos a sus nombres completos
$candidatos = [
    1 => 'Nasry Asfura - Partido Nacional',
    2 => 'Salvador Nasralla - Partido Liberal',
    3 => 'Rixi Moncada - Partido Libre',
    4 => 'Mario Rivera - Democracia Cristiana',
    6 => 'Jorge Ávila - PINU',
    7 => 'Nelson Ávila - PINU'
];

$votantes = [];
$mensaje_error = '';

try {
    // Consulta para obtener todos los votantes y sus votos
    $sql = "SELECT nombre, apellido, dni, departamento, genero, correo, id_candidato, fecha_registro FROM votantes ORDER BY fecha_registro DESC";
    $result = $conn->query($sql);

    if ($result === false) {
        throw new Exception("Error en la consulta: " . $conn->error);
    }

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Reemplazar el ID del candidato con su nombre completo
            $row['candidato_nombre'] = $candidatos[$row['id_candidato']] ?? 'Candidato Desconocido';
            $votantes[] = $row;
        }
    } else {
        $mensaje_error = "No hay votantes registrados aún.";
    }
} catch (Exception $e) {
    $mensaje_error = "Ocurrió un error al cargar los datos: " . $e->getMessage();
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f0f2f5;
            color: #333;
            padding: 20px;
        }
        .admin-container {
            max-width: 1200px;
            margin: auto;
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        h1 {
            color: #007bff;
            text-align: center;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: white;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        tr:hover {
            background-color: #e9f5ff;
        }
        .error-message {
            color: red;
            text-align: center;
            font-size: 1.2em;
        }
        .btn-back {
            display: block;
            width: 200px;
            margin: 20px auto;
            padding: 10px;
            text-align: center;
            background-color: #6c757d;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.2s;
        }
        .btn-back:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1>Panel de Administración de Votos</h1>

        <?php if (!empty($mensaje_error)): ?>
            <p class="error-message"><?php echo $mensaje_error; ?></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Apellido</th>
                        <th>DNI</th>
                        <th>Departamento</th>
                        <th>Género</th>
                        <th>Correo</th>
                        <th>Candidato</th>
                        <th>Fecha de Voto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($votantes as $votante): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($votante['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($votante['apellido']); ?></td>
                            <td><?php echo htmlspecialchars($votante['dni']); ?></td>
                            <td><?php echo htmlspecialchars($votante['departamento']); ?></td>
                            <td><?php echo htmlspecialchars($votante['genero']); ?></td>
                            <td><?php echo htmlspecialchars($votante['correo']); ?></td>
                            <td><?php echo htmlspecialchars($votante['candidato_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($votante['fecha_registro']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <a href="index.php" class="btn-back">Volver al Inicio</a>
    </div>
</body>
</html>