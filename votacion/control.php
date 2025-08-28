<?php

// =========================================================================
// ARCHIVO: control.php
// DESCRIPCIÓN: Panel de administración para gestionar una votación.
// =========================================================================

// Configura la base de datos
$servername = "localhost";
$username = "root"; // Generalmente es "root" en un entorno local
$password = ""; // La contraseña suele estar vacía en local
$dbname = "votacion"; // Nombre de tu base de datos

// CONTRSEÑA DE ACCESO AL PANEL DE ADMINISTRACIÓN
// IMPORTANTE: CAMBIA "12345" POR LA QUE QUIERAS USAR
$password_admin = "12345";

// Verifica si se ha enviado una contraseña y si es correcta
// Se usa $_REQUEST para verificar tanto POST como GET
$submitted_password = $_REQUEST['password'] ?? '';
if ($submitted_password === $password_admin) {
    // La contraseña es correcta, continúa con el código del panel
} else {
    // La contraseña es incorrecta o no se ha enviado, muestra el formulario de acceso
    echo '
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Acceso Restringido</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f4f4f4;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }
            .login-container {
                background-color: #fff;
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
                text-align: center;
            }
            .login-container h2 {
                color: #333;
            }
            .login-container input[type="password"] {
                width: 100%;
                padding: 10px;
                margin: 15px 0;
                border: 1px solid #ddd;
                border-radius: 4px;
                box-sizing: border-box;
            }
            .login-container button {
                width: 100%;
                padding: 10px;
                background-color: #007bff;
                color: #fff;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                transition: background-color 0.3s ease;
            }
            .login-container button:hover {
                background-color: #0056b3;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <h2>Acceso Restringido</h2>
            <p>Ingresa la contraseña para acceder al panel de control.</p>
            <form action="control.php" method="POST">
                <input type="password" name="password" placeholder="Contraseña de administrador" required>
                <button type="submit">Ingresar</button>
            </form>
        </div>
    </body>
    </html>
    ';
    exit(); // Sale del script para que no se ejecute el resto del código
}

// Si la contraseña es correcta, continúa con el código del panel de administración.
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica la conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Lógica para agregar un nuevo candidato
if (isset($_POST['agregar_candidato'])) {
    $nombre = $_POST['nombre_candidato'];
    $partido = $_POST['partido'];

    // Usar sentencia preparada para prevenir inyección SQL
    $stmt = $conn->prepare("INSERT INTO candidatos (nombre_candidato, partido) VALUES (?, ?)");
    $stmt->bind_param("ss", $nombre, $partido);

    if ($stmt->execute()) {
        // La redirección ahora se maneja en el cliente con JavaScript
    } else {
        echo "<script>alert('Error al agregar el candidato: " . $stmt->error . "');</script>";
    }
    $stmt->close();
}

// Lógica para eliminar un voto
if (isset($_GET['eliminar_voto'])) {
    $id_voto = $conn->real_escape_string($_GET['eliminar_voto']);
    $sql = "DELETE FROM votantes WHERE id = '$id_voto'";
    if ($conn->query($sql) === TRUE) {
        // No se necesita alerta ni redirección aquí, el modal de confirmación de JS ya lo gestiona.
    } else {
        echo "<script>alert('Error al eliminar el voto: " . $conn->error . "');</script>";
    }
}

// Lógica para eliminar un candidato
if (isset($_GET['eliminar_candidato'])) {
    $id_candidato = $conn->real_escape_string($_GET['eliminar_candidato']);
    $sql = "DELETE FROM candidatos WHERE id = '$id_candidato'";
    if ($conn->query($sql) === TRUE) {
        // No se necesita alerta ni redirección aquí, el modal de confirmación de JS ya lo gestiona.
    } else {
        echo "<script>alert('Error al eliminar el candidato: " . $conn->error . "');</script>";
    }
}

// Lógica para resetear todos los votos
if (isset($_POST['resetear_votos'])) {
    $sql = "TRUNCATE TABLE votantes";
    if ($conn->query($sql) === TRUE) {
        // No se necesita alerta ni redirección aquí, el modal de confirmación de JS ya lo gestiona.
    } else {
        echo "<script>alert('Error al resetear los votos: " . $conn->error . "');</script>";
    }
}


// Lógica para insertar los candidatos iniciales si la tabla está vacía
$check_candidatos_sql = "SELECT COUNT(*) AS count FROM candidatos";
$result_check = $conn->query($check_candidatos_sql);
$row_check = $result_check->fetch_assoc();
if ($row_check['count'] == 0) {
    $insert_candidatos_sql = "INSERT INTO candidatos (nombre_candidato, partido) VALUES
    ('Andrés García', 'Partido del Sol'),
    ('Sofía Herrera', 'Partido de la Luna'),
    ('Carlos Ruiz', 'Partido de las Estrellas')";
    if ($conn->query($insert_candidatos_sql) === TRUE) {
        echo "<script>console.log('Candidatos iniciales insertados exitosamente.');</script>";
    } else {
        echo "<script>console.error('Error al insertar candidatos iniciales: " . $conn->error . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración</title>
    <style>
        /* Estilos generales */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 20px;
        }
        h1, h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        a {
            color: #d9534f;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        form {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }
        form input[type="text"] {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-right: 10px;
        }
        form button {
            padding: 8px 15px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        form button:hover {
            background-color: #218838;
        }

        /* Estilos para el botón de reseteo */
        .reset-button-container {
            margin-top: 20px;
            text-align: center;
        }

        .reset-button {
            padding: 10px 20px;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .reset-button:hover {
            background-color: #c82333;
        }
        /* Estilos del modal de confirmación */
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 400px;
            text-align: center;
            border-radius: 8px;
        }
        .modal-buttons button {
            padding: 10px 20px;
            margin: 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        #confirmBtn {
            background-color: #d9534f;
            color: white;
        }
        #cancelBtn {
            background-color: #5cb85c;
            color: white;
        }
    </style>
</head>
<body>

    <h1>Panel de Administración</h1>

    <!-- Modal de confirmación personalizado -->
    <div id="confirmationModal" class="modal">
        <div class="modal-content">
            <p id="modalMessage"></p>
            <div class="modal-buttons">
                <button id="confirmBtn">Confirmar</button>
                <button id="cancelBtn">Cancelar</button>
            </div>
        </div>
    </div>
    
    <!-- Script para el modal de confirmación -->
    <script>
        function showCustomConfirm(message, callback) {
            const modal = document.getElementById('confirmationModal');
            const modalMessage = document.getElementById('modalMessage');
            const confirmBtn = document.getElementById('confirmBtn');
            const cancelBtn = document.getElementById('cancelBtn');

            modalMessage.textContent = message;
            modal.style.display = 'block';

            const handleConfirm = () => {
                modal.style.display = 'none';
                confirmBtn.removeEventListener('click', handleConfirm);
                cancelBtn.removeEventListener('click', handleCancel);
                callback(true);
            };

            const handleCancel = () => {
                modal.style.display = 'none';
                confirmBtn.removeEventListener('click', handleConfirm);
                cancelBtn.removeEventListener('click', handleCancel);
                callback(false);
            };

            confirmBtn.addEventListener('click', handleConfirm);
            cancelBtn.addEventListener('click', handleCancel);
        }

        // Reemplaza las llamadas a `confirm()` con la función personalizada
        document.addEventListener('DOMContentLoaded', () => {
            const deleteButtons = document.querySelectorAll('a[href*="eliminar_voto"], a[href*="eliminar_candidato"]');
            deleteButtons.forEach(button => {
                const originalHref = button.getAttribute('href');
                button.onclick = (e) => {
                    e.preventDefault();
                    const message = e.target.getAttribute('data-confirm-message');
                    showCustomConfirm(message, (result) => {
                        if (result) {
                            window.location.href = originalHref;
                        }
                    });
                };
            });
            
            const resetButton = document.querySelector('.reset-button');
            const resetForm = resetButton.closest('form');
            resetForm.onsubmit = (e) => {
                e.preventDefault();
                showCustomConfirm('¿Estás SEGURO de que deseas eliminar TODOS los votos? Esta acción no se puede deshacer.', (result) => {
                    if (result) {
                        resetForm.submit();
                    }
                });
            };
        });
    </script>

    <!-- Nuevo formulario para agregar candidatos -->
    <h2>Agregar Candidato</h2>
    <form action="control.php" method="POST">
        <input type="hidden" name="password" value="<?php echo htmlspecialchars($password_admin); ?>">
        <input type="text" name="nombre_candidato" placeholder="Nombre del Candidato" required>
        <input type="text" name="partido" placeholder="Partido Político" required>
        <button type="submit" name="agregar_candidato">Agregar Candidato</button>
    </form>
    
    <br>
    
    <!-- Secciones del panel ya existentes -->
    <h2>Votos Registrados</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Votante</th>
                <th>Candidato</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Consulta para unir las tablas y obtener el nombre del candidato
            $sql_votos = "SELECT
                                v.id,
                                CONCAT(v.nombre, ' ', v.apellido) AS nombre_votante,
                                c.nombre_candidato
                            FROM
                                votantes AS v
                            JOIN
                                candidatos AS c ON v.id_candidato = c.id
                            ORDER BY
                                v.id DESC";
            $result = $conn->query($sql_votos);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row["id"]) . "</td>";
                    echo "<td>" . htmlspecialchars($row["nombre_votante"]) . "</td>";
                    echo "<td>" . htmlspecialchars($row["nombre_candidato"]) . "</td>";
                    echo "<td><a href='control.php?eliminar_voto=" . htmlspecialchars($row["id"]) . "&password=" . htmlspecialchars($password_admin) . "' data-confirm-message='¿Estás seguro de que deseas eliminar este voto?'>Eliminar</a></td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='4'>No hay votos registrados.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <br>

    ---
    
    <h2>Votos por Departamento y Partido</h2>
    <p>Este es el conteo dinámico de votos.</p>
    <table>
        <thead>
            <tr>
                <th>Departamento</th>
                <th>Partido</th>
                <th>Total de Votos</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Consulta para unir las tablas y obtener el nombre del partido
            $sql_conteo = "SELECT
                                v.departamento,
                                c.partido,
                                COUNT(v.id) AS total_votos
                            FROM
                                votantes AS v
                            JOIN
                                candidatos AS c ON v.id_candidato = c.id
                            GROUP BY
                                v.departamento,
                                c.partido
                            ORDER BY
                                v.departamento,
                                total_votos DESC";
            
            $result_conteo = $conn->query($sql_conteo);
            
            if ($result_conteo === FALSE) {
                die("Error en la consulta de conteo de votos: " . $conn->error);
            }

            if ($result_conteo->num_rows > 0) {
                while ($row = $result_conteo->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['departamento']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['partido']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['total_votos']) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='3'>No hay votos registrados por departamento.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <br>

    ---

    <h2>Candidatos Registrados</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Partido</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Consulta para obtener los datos de los candidatos
            $sql_candidatos = "SELECT id, nombre_candidato, partido FROM candidatos ORDER BY id ASC";
            $result = $conn->query($sql_candidatos);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row["id"]) . "</td>";
                    echo "<td>" . htmlspecialchars($row["nombre_candidato"]) . "</td>";
                    echo "<td>" . htmlspecialchars($row["partido"]) . "</td>";
                    echo "<td><a href='control.php?eliminar_candidato=" . htmlspecialchars($row["id"]) . "&password=" . htmlspecialchars($password_admin) . "' data-confirm-message='¿Estás seguro de que deseas eliminar a este candidato?'>Eliminar</a></td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='4'>No hay candidatos registrados.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <div class="reset-button-container">
        <form action="control.php" method="POST">
            <input type="hidden" name="password" value="<?php echo htmlspecialchars($password_admin); ?>">
            <button type="submit" name="resetear_votos" class="reset-button">Resetear Todos los Votos</button>
        </form>
    </div>

</body>
</html>
<?php
$conn->close();
?>