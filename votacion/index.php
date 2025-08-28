<?php
session_start();
// Incluir el archivo de conexión a la base de datos
include 'db.php';

// Variable para almacenar y mostrar mensajes de éxito o error al usuario
$mensaje_feedback = '';

// Verificar si la solicitud es un POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger y sanear los datos del formulario
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $dni = $_POST['dni'] ?? '';
    $password = $_POST['password'] ?? '';
    $fecha_nacimiento = $_POST['nacimiento'] ?? ''; // Variable corregida
    $departamento = $_POST['departamento'] ?? '';
    $genero = $_POST['genero'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $id_candidato = $_POST['candidato'] ?? '';
    $imagen_rostro_base64 = $_POST['imagen_rostro'] ?? '';

    // Establecer la zona horaria y la fecha de registro
    date_default_timezone_set('America/Tegucigalpa');
    $fecha_registro = date("Y-m-d H:i:s");

    // Decodificar la imagen de Base64 y guardarla en el servidor
    $ruta_rostro = null;
    if (!empty($imagen_rostro_base64)) {
        // Remover el prefijo de datos de la imagen
        $imagen_rostro_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $imagen_rostro_base64));

        // Generar un nombre único para el archivo
        $nombre_archivo_rostro = uniqid('rostro_', true) . '.png';
        $ruta_rostro = 'uploads/rostros/' . $nombre_archivo_rostro;

        // Guardar la imagen en el servidor
        file_put_contents($ruta_rostro, $imagen_rostro_data);
    }
    
    // Validar que todos los campos requeridos estén llenos
    if (empty($nombre) || empty($apellido) || empty($dni) || empty($password) || empty($id_candidato) || empty($ruta_rostro)) {
        $mensaje_feedback = "<h3 style='color:red; text-align:center;'>❌ Faltan campos obligatorios o no se ha capturado el rostro.</h3>";
    } else {
        // El DNI no existe, procedemos a insertar el nuevo votante.
        // Hash de la contraseña para seguridad antes de guardarla.
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $ha_votado = 1;

        // Preparar la consulta para verificar si el DNI ya está registrado
        $verificar = $conn->prepare("SELECT id FROM votantes WHERE dni = ?");
        $verificar->bind_param("s", $dni);
        $verificar->execute();
        $verificar->store_result();

        if ($verificar->num_rows > 0) {
            // Si el DNI ya está registrado
            $mensaje_feedback = "<h3 style='color:red; text-align:center;'>❌ Este número de identidad ya está registrado.</h3>";
        } else {
            // Preparar la consulta para insertar los datos
            $sql_insert = "INSERT INTO votantes (nombre, apellido, dni, fecha_nacimiento, departamento, genero, correo, password_hash, imagen_rostro, ha_votado, id_candidato, fecha_registro) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            // Verificamos si la preparación de la consulta de inserción fue exitosa
            if ($stmt_insert = $conn->prepare($sql_insert)) {
                $stmt_insert->bind_param("sssssssssiis", $nombre, $apellido, $dni, $fecha_nacimiento, $departamento, $genero, $correo, $password_hash, $ruta_rostro, $ha_votado, $id_candidato, $fecha_registro);
                
                // Ahora, ejecutamos la consulta y manejamos el resultado
                if ($stmt_insert->execute()) {
                    // Si la operación es exitosa:
                    $_SESSION['voto_datos'] = [
                        'nombre' => $nombre,
                        'apellido' => $apellido,
                        'dni' => $dni,
                        'departamento' => $departamento,
                        'genero' => $genero,
                        'correo' => $correo,
                        'candidato' => $id_candidato
                    ];
                    header("Location: exito.php");
                    exit();
                } else {
                    // Si la ejecución de la consulta falla
                    $mensaje_feedback = "<h3 style='color:red; text-align:center;'>❌ Error al guardar el votante: " . $stmt_insert->error . "</h3>";
                }
                $stmt_insert->close();
            } else {
                // Si la preparación de la consulta de inserción falla
                $mensaje_feedback = "<h3 style='color:red; text-align:center;'>❌ Error en la preparación de la consulta de inserción: " . $conn->error . "</h3>";
            }
        }
        $verificar->close();
    }
}
// Cierra la conexión a la base de datos al final del script
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Votación Ciudadana</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        body {
            font-family: sans-serif;
            background: #f4f4f4;
            padding: 20px;
        }
        .contenedor {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        label {
            font-weight: bold;
            margin-top: 10px;
            display: block;
        }
        input, select, button {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        button[type="submit"] {
            background-color: #007bff;
            color: white;
            border: none;
            font-weight: bold;
            cursor: pointer;
        }
        video, canvas {
            display: block;
            margin: 10px auto;
            max-width: 100%;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        /* Estilos para la boleta */
        .boleta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }
        .tarjeta {
            flex: 1 1 45%;
            border: 2px solid #007bff;
            border-radius: 8px;
            padding: 15px;
            background: #e9f5ff;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .tarjeta:hover {
            transform: scale(1.02);
        }
        .tarjeta input {
            display: none;
        }
        .tarjeta .contenido {
            text-align: center;
        }
        .tarjeta img {
            width: 60px;
            margin-bottom: 10px;
        }
        .tarjeta h3 {
            margin: 5px 0;
            color: #007bff;
        }
        .tarjeta p {
            margin: 0;
            font-size: 14px;
            color: #333;
        }
        .tarjeta input:checked + .contenido {
            background-color: #cce5ff;
            border-radius: 6px;
        }
    </style>
</head>
<body>
    <div class="contenedor">
        <h1>Registro de Votación</h1>
        <?php echo $mensaje_feedback; ?>
        
        <form action="index.php" method="POST" id="formularioVoto" enctype="multipart/form-data">
            <label>Nombre:</label>
            <input type="text" name="nombre" required>

            <label>Apellido:</label>
            <input type="text" name="apellido" required>

            <label>Número de Identidad:</label>
            <input type="text" id="dni" name="dni" required placeholder="Número de Identidad">
            <div id="mensaje-dni"></div>

            <label>Contraseña:</label>
            <input type="password" name="password" required>

            <label>Fecha de nacimiento:</label>
            <input type="date" name="nacimiento" required>

            <label>Departamento:</label>
            <select name="departamento" required>
                <option value="">Selecciona tu departamento</option>
                <option value="Atlántida">Atlántida</option>
                <option value="Choluteca">Choluteca</option>
                <option value="Colón">Colón</option>
                <option value="Comayagua">Comayagua</option>
                <option value="Copán">Copán</option>
                <option value="Cortés">Cortés</option>
                <option value="El Paraíso">El Paraíso</option>
                <option value="Francisco Morazán">Francisco Morazán</option>
                <option value="Gracias a Dios">Gracias a Dios</option>
                <option value="Intibucá">Intibucá</option>
                <option value="Islas de la Bahía">Islas de la Bahía</option>
                <option value="La Paz">La Paz</option>
                <option value="Lempira">Lempira</option>
                <option value="Ocotepeque">Ocotepeque</option>
                <option value="Olancho">Olancho</option>
                <option value="Santa Bárbara">Santa Bárbara</option>
                <option value="Valle">Valle</option>
                <option value="Yoro">Yoro</option>
            </select>

            <label>Género:</label>
            <select name="genero" required>
                <option value="">Selecciona tu género</option>
                <option value="Masculino">Masculino</option>
                <option value="Femenino">Femenino</option>
                <option value="Otro">Otro</option>
            </select>

            <label>Correo electrónico:</label>
            <input type="email" name="correo" required>

            <label>Selecciona tu candidato:</label>
            <div class="boleta">
                <label class="tarjeta">
                    <input type="radio" name="candidato" value="1" required>
                    <div class="contenido">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/National_Party_of_Honduras_Logo.svg/2560px-National_Party_of_Honduras_Logo.svg.png" alt="Bandera Partido Nacional">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT_9lOEAB1vecr8Wj-mcG71glYw-r44eNEK-A&s" alt="Foto Candidato 1" style="width:80px; border-radius:50%; margin-top:10px;">
                        <h3>Nasry Asfura</h3>
                        <p>Partido Nacional</p>
                    </div>
                </label>

                <label class="tarjeta">
                    <input type="radio" name="candidato" value="2" required>
                    <div class="contenido">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/3/31/Liberal_Party_of_Honduras_flag.svg/600px-Liberal_Party_of_Honduras_flag.svg.png" alt="Bandera Partido Liberal">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT4e_-gL9H02qzs1iMqCf0h-t1nEtWikXNJ6g&s" alt="Foto Candidato 2" style="width:80px; border-radius:50%; margin-top:10px;">
                        <h3>Salvador Nasralla</h3>
                        <p>Partido Liberal</p>
                    </div>
                </label>

                <label class="tarjeta">
                    <input type="radio" name="candidato" value="3" required>
                    <div class="contenido">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTOYhKFN2Ro_SMwG_6tVMI4KjsBxM-HJG4M_g&s" alt="Bandera Partido Libre">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT5Jwhxf5C2CID5gNEe2YGQUkZGY08T7vhYpg&s" alt="Foto Candidato 3" style="width:80px; border-radius:50%; margin-top:10px;">
                        <h3>Rixi Moncada</h3>
                        <p>Partido Libre</p>
                    </div>
                </label>

                <label class="tarjeta">
                    <input type="radio" name="candidato" value="4" required>
                    <div class="contenido">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/af/Christian_Democratic_Party_of_Honduras_logo.svg/640px-Christian_Democratic_Party_of_Honduras_logo.svg.png" alt="Bandera Democracia Cristiana">
                        <img src="https://www.elheraldo.hn/binrepository/900x900/0c0/0d0/none/45933/AYPU/fp-chano-221117_EH1131411_MG117510669.jpg" alt="Foto Candidato 4" style="width:80px; border-radius:50%; margin-top:10px;">
                        <h3>Mario Rivera</h3>
                        <p>Democracia Cristiana</p>
                    </div>
                </label>
                
                <label class="tarjeta">
                    <input type="radio" name="candidato" value="6" required>
                    <div class="contenido">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSz-NU5m1EkBb_Fxzek3UVnxBKrSdmSrsht3A&s" alt="Bandera PINU">
                        <img src="https://proceso.hn/wp-content/uploads/2021/02/Nelson-Avila.jpg" alt="Foto Candidato 6" style="width:80px; border-radius:50%; margin-top:10px;">
                        <h3>Jorge Ávila</h3>
                        <p>PINU</p>
                    </div>
                </label>

                <label class="tarjeta">
                    <input type="radio" name="candidato" value="7" required>
                    <div class="contenido">
                        <img src="data:image/png;base64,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" alt="Bandera Salvador de Honduras">
                        <img src="data:image/jpeg;base64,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" alt="Foto Candidato 7" style="width:80px; border-radius:50%; margin-top:10px;">
                        <h3>José Coto</h3>
                        <p>Partido Vamos</p>
                    </div>
                </label>

                <label class="tarjeta">
                    <input type="radio" name="candidato" value="9" required>
                    <div class="contenido">
                        <img src="data:image/png;base64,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" alt="Bandera Salvador de Honduras">
                        <img src="https://cdn-icons-png.flaticon.com/512/660/660611.png" alt="Foto Candidato 9" style="width:80px; border-radius:50%; margin-top:10px;">
                        <h3>Sin Candidato</h3>
                        <p>Salvador de Honduras</p>
                    </div>
                </label>
            </div>
            
            <label>Captura facial:</label>
            <video id="video" autoplay></video>
            <canvas id="canvas" style="display:none;"></canvas>
            <input type="hidden" name="imagen_rostro" id="imagen-rostro">
            <button type="button" id="capturar-btn">Capturar Rostro</button>
            <button type="submit">Emitir Voto</button>
        </form>
        <script>
            // Tu código JavaScript para manejar la cámara, el lienzo y el formulario
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const capturarBtn = document.getElementById('capturar-btn');
            const imagenInput = document.getElementById('imagen-rostro');

            // Acceder a la cámara
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(stream => {
                    video.srcObject = stream;
                })
                .catch(err => {
                    console.error("Error al acceder a la cámara: " + err);
                    alert("No se pudo acceder a la cámara. Asegúrate de dar los permisos necesarios.");
                });

            // Función para capturar la imagen
            function capturar() {
                canvas.style.display = 'block';
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                const dataUrl = canvas.toDataURL('image/png');
                imagenInput.value = dataUrl;
                alert("¡Imagen capturada con éxito!");
            }

            // Evento del botón de captura
            capturarBtn.addEventListener('click', function(event) {
                event.preventDefault(); // Evita que el formulario se envíe
                capturar();
            });

            // --- LÓGICA DEL BOTÓN DE "EMITIR VOTO" Y VALIDACIÓN ---
            const formulario = document.getElementById('formularioVoto');

            formulario.addEventListener('submit', function(event) {
                let candidatoSeleccionado = document.querySelector('input[name="candidato"]:checked');
                let imagenCapturada = document.getElementById('imagen-rostro').value;
                
                // Valida que se haya seleccionado un candidato
                if (!candidatoSeleccionado) {
                    alert('Por favor, selecciona un candidato antes de votar.');
                    event.preventDefault(); // Detiene el envío del formulario
                    return;
                }
                
                // Valida que se haya capturado una imagen
                if (!imagenCapturada) {
                    alert('Por favor, captura tu rostro antes de votar.');
                    event.preventDefault(); // Detiene el envío del formulario
                    return;
                }
            });
        </script>
    </div>
</body>
</html>