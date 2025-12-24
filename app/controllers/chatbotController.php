<?php
session_start();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/gemini.php';

header('Content-Type: application/json');

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$mensaje = $_POST['mensaje'] ?? '';
$nivelAcceso = $_SESSION['nivel_acceso'] ?? 'invitado';

if (empty($mensaje)) {
    echo json_encode(['success' => false, 'message' => 'Mensaje vacío']);
    exit;
}

// ============= FUNCIONES DEL SISTEMA =============

function obtenerContextoSistema($conexion, $nivelAcceso) {
    $contexto = "Sistema de Inventario - Usuario: " . ucfirst($nivelAcceso) . "\n\n";
    
    // Estadísticas de productos
    $queryProductos = "SELECT COUNT(*) as total, 
                       SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) as disponibles
                       FROM PRODUCTO";
    $resultProductos = $conexion->query($queryProductos);
    $productos = $resultProductos->fetch_assoc();
    
    $contexto .= "Inventario: " . $productos['total'] . " productos totales\n";
    $contexto .= "Disponibles: " . $productos['disponibles'] . "\n";
    
    return $contexto;
}

function procesarMensajeLocal($mensaje, $conexion, $nivelAcceso) {
    $mensajeOriginal = trim($mensaje);
    $mensaje = strtolower($mensajeOriginal);
    
    // ============= COMANDOS DE BÚSQUEDA =============
    
    // BUSCAR PRODUCTO ESPECÍFICO (sinónimos: buscar|busca|encuentra|encontrar)
    if (preg_match('/\b(buscar|busca|encuentra|encontrar)\s+producto\s+(.+)/i', $mensajeOriginal, $matches)) {
        $termino = trim($matches[2]);
        $query = "SELECT P.id_producto, P.nombre, P.precio, P.stock, P.descripcion, C.nombre as categoria 
                  FROM PRODUCTO P 
                  JOIN CATEGORIA C ON P.id_categoria = C.id_categoria 
                  WHERE P.nombre LIKE ? 
                  ORDER BY P.nombre LIMIT 5";
        $stmt = $conexion->prepare($query);
        $busqueda = '%' . $termino . '%';
        $stmt->bind_param('s', $busqueda);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $respuesta = "🔍 Productos encontrados para '" . $termino . "':\n\n";
            while ($row = $result->fetch_assoc()) {
                $disponible = $row['stock'] > 0 ? '✅' : '❌';
                $respuesta .= $disponible . " " . $row['nombre'] . "\n";
                $respuesta .= "   💰 Precio: $" . number_format($row['precio'], 2) . "\n";
                $respuesta .= "   📊 Stock: " . $row['stock'] . " unidades\n";
                $respuesta .= "   🏷️ Categoría: " . $row['categoria'] . "\n";
                $respuesta .= "   🆔 ID: " . $row['id_producto'] . "\n\n";
            }
            return $respuesta;
        }
        return "❌ No encontré productos con ese nombre. Intenta con otro término.";
    }
    // Si falta el término en 'buscar producto'
    if (preg_match('/\b(buscar|busca|encuentra|encontrar)\s+producto\s*$/i', $mensajeOriginal)) {
        return "Necesito el nombre. Ejemplo: buscar producto Intel Core i9-12900K";
    }
    
    // PRECIO DE UN PRODUCTO
    if (preg_match('/precio\s+(de\s+)?(.+)/i', $mensajeOriginal, $m)) {
        $termino = trim($m[2]);
        if ($termino) {
            $q = "SELECT nombre, precio, stock FROM PRODUCTO WHERE nombre LIKE ? ORDER BY INSTR(LOWER(nombre), LOWER(?)) LIMIT 1";
            $stmt = $conexion->prepare($q);
            $like = '%' . $termino . '%';
            $stmt->bind_param('ss', $like, $termino);
            $stmt->execute();
            $r = $stmt->get_result();
            if ($r->num_rows > 0) {
                $p = $r->fetch_assoc();
                $disp = $p['stock'] > 0 ? 'Disponible ✅' : 'Agotado ❌';
                return "💰 Precio de " . $p['nombre'] . ": $" . number_format($p['precio'], 2) . "\n📊 " . $disp;
            }
            return "❌ No encontré un producto que coincida con '" . $termino . "'.";
        }
    }

    // VER TODOS LOS PRODUCTOS
    if (preg_match('/ver productos|listar productos|mostrar productos/i', $mensaje)) {
        $query = "SELECT P.nombre, P.precio, P.stock, C.nombre as categoria 
                  FROM PRODUCTO P 
                  JOIN CATEGORIA C ON P.id_categoria = C.id_categoria 
                  ORDER BY P.nombre LIMIT 15";
        $result = $conexion->query($query);
        
        if ($result->num_rows > 0) {
            $respuesta = "📦 PRODUCTOS DISPONIBLES:\n\n";
            $contador = 1;
            while ($row = $result->fetch_assoc()) {
                $disponible = $row['stock'] > 0 ? '✅' : '⭕';
                $respuesta .= $contador . ". " . $disponible . " " . $row['nombre'] . "\n";
                $respuesta .= "    💰 $" . number_format($row['precio'], 2);
                $respuesta .= " | 📊 Stock: " . $row['stock'];
                $respuesta .= " | 🏷️ " . $row['categoria'] . "\n\n";
                $contador++;
            }
            return $respuesta . "Mostrando primeros 15 productos.";
        }
        return "No hay productos en el sistema.";
    }
    
    // PRODUCTOS CON BAJO STOCK
    if (preg_match('/bajo stock|sin stock|stock bajo|productos agotados/i', $mensaje)) {
        $query = "SELECT nombre, stock, precio FROM PRODUCTO WHERE stock <= 5 ORDER BY stock ASC, nombre LIMIT 10";
        $result = $conexion->query($query);
        
        if ($result->num_rows > 0) {
            $respuesta = "⚠️ PRODUCTOS CON BAJO STOCK:\n\n";
            while ($row = $result->fetch_assoc()) {
                $emoji = $row['stock'] == 0 ? '🔴' : ($row['stock'] <= 2 ? '🟠' : '🟡');
                $respuesta .= $emoji . " " . $row['nombre'] . "\n";
                $respuesta .= "   📊 Stock: " . $row['stock'] . " unidades\n";
                $respuesta .= "   💰 $" . number_format($row['precio'], 2) . "\n\n";
            }
            return $respuesta;
        }
        return "✅ Todos los productos tienen stock suficiente (más de 5 unidades).";
    }
    
    // ============= GESTIÓN DE CLIENTES =============
    
    // VER CLIENTES
    if (preg_match('/ver clientes|listar clientes|mostrar clientes/i', $mensaje)) {
        $query = "SELECT nombre, apellido, email, telefono FROM CLIENTE ORDER BY nombre LIMIT 10";
        $result = $conexion->query($query);
        
        if ($result->num_rows > 0) {
            $respuesta = "👥 CLIENTES REGISTRADOS:\n\n";
            $contador = 1;
            while ($row = $result->fetch_assoc()) {
                $respuesta .= $contador . ". " . $row['nombre'] . " " . $row['apellido'] . "\n";
                $respuesta .= "   📧 " . $row['email'] . "\n";
                $respuesta .= "   📞 " . $row['telefono'] . "\n\n";
                $contador++;
            }
            return $respuesta . "Mostrando primeros 10 clientes.";
        }
        return "No hay clientes registrados en el sistema.";
    }
    
    // BUSCAR CLIENTE (sinónimos: buscar|busca|encuentra|encontrar)
    if (preg_match('/\b(buscar|busca|encuentra|encontrar)\s+cliente\s+(.+)/i', $mensajeOriginal, $matches)) {
        $termino = trim($matches[2]);
        $query = "SELECT id_cliente, nombre, apellido, email, telefono 
                  FROM CLIENTE 
                  WHERE nombre LIKE ? OR apellido LIKE ? OR email LIKE ? 
                  LIMIT 5";
        $stmt = $conexion->prepare($query);
        $busqueda = '%' . $termino . '%';
        $stmt->bind_param('sss', $busqueda, $busqueda, $busqueda);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $respuesta = "🔍 Clientes encontrados:\n\n";
            while ($row = $result->fetch_assoc()) {
                $respuesta .= "👤 " . $row['nombre'] . " " . $row['apellido'] . "\n";
                $respuesta .= "   📧 " . $row['email'] . "\n";
                $respuesta .= "   📞 " . $row['telefono'] . "\n";
                $respuesta .= "   🆔 ID: " . $row['id_cliente'] . "\n\n";
            }
            return $respuesta;
        }
        return "❌ No encontré clientes con ese criterio.";
    }
    // Si falta el término en 'buscar cliente'
    if (preg_match('/\b(buscar|busca|encuentra|encontrar)\s+cliente\s*$/i', $mensajeOriginal)) {
        return "Necesito el nombre. Ejemplo: buscar cliente Juan";
    }
    
    // AGREGAR CLIENTE (sinónimos y guía si faltan datos)
    if (preg_match('/\b(agregar|agrega|añadir|añade|anadir|crear|insertar|registrar)\s+cliente(?:\s+(.+))?/i', $mensajeOriginal, $matches)) {
        // Si no se proporcionaron datos, mostrar formato esperado
        if (!isset($matches[2]) || trim($matches[2]) === '') {
            return "Para agregar un cliente, usa:\n" .
                   "agregar cliente Nombre|Apellido|Email|Telefono\n\n" .
                   "Ejemplo:\n" .
                   "agregar cliente Juan|Pérez|juan@email.com|555-1234";
        }

        // Formato: nombre|apellido|email|telefono
        $datos = array_map('trim', explode('|', trim($matches[2])));
        
        if (count($datos) < 4) {
            return "❌ Formato incorrecto.\n\n📝 Usa: agregar cliente nombre|apellido|email|telefono\n\n💡 Ejemplo:\nagregar cliente Juan|Pérez|juan@email.com|555-1234";
        }
        
        list($nombre, $apellido, $email, $telefono) = $datos;
        
        // Validar email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "❌ El email no es válido.";
        }
        
        $query = "INSERT INTO CLIENTE (nombre, apellido, email, telefono) VALUES (?, ?, ?, ?)";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('ssss', $nombre, $apellido, $email, $telefono);
        
        if ($stmt->execute()) {
            $id_nuevo = $conexion->insert_id;
            return "✅ Cliente agregado exitosamente!\n\n" .
                   "👤 " . $nombre . " " . $apellido . "\n" .
                   "📧 " . $email . "\n" .
                   "📞 " . $telefono . "\n" .
                   "🆔 ID: " . $id_nuevo;
        }
        return "❌ Error al agregar cliente: " . $conexion->error;
    }
    
    // ============= GESTIÓN DE PRODUCTOS (Admin/Gerente) =============
    
    // AGREGAR PRODUCTO (sinónimos y 'un/una' opcional)
    if (preg_match('/\b(agregar|agrega|añadir|añade|anadir|crear|insertar)\s+(?:un|una)?\s*producto(?:\s+(.+))?/i', $mensajeOriginal, $matches)) {
        if (!in_array($nivelAcceso, ['administrador', 'gerente'])) {
            return "❌ No tienes permisos para agregar productos.\n\n🔒 Solo administradores y gerentes pueden realizar esta acción.";
        }
        // Si no se proporcionaron datos, devolver guía
        if (!isset($matches[2]) || trim($matches[2]) === '') {
            return "Para agregar un producto, usa:\n" .
                   "agregar producto Nombre|Precio|Stock|CategoriaID|Descripción\n\n" .
                   "Ejemplo:\n" .
                   "agregar producto Intel Core i9-12900K|599.99|5|2|CPU de 12ª gen";
        }

        // Formato: nombre|precio|stock|categoria_id|descripcion
        $datos = array_map('trim', explode('|', trim($matches[2])));
        
        if (count($datos) < 4) {
            return "❌ Formato incorrecto.\n\n📝 Usa: agregar producto nombre|precio|stock|categoria_id|descripcion\n\n💡 Ejemplo:\nagregar producto Laptop Dell|1200|10|1|Laptop gaming de alta gama";
        }
        
        $nombre = $datos[0];
        $precio = floatval($datos[1]);
        $stock = intval($datos[2]);
        $categoria = intval($datos[3]);
        $descripcion = isset($datos[4]) ? $datos[4] : 'Sin descripción';
        
        // Validar categoría
        $queryCat = "SELECT nombre FROM CATEGORIA WHERE id_categoria = ?";
        $stmtCat = $conexion->prepare($queryCat);
        $stmtCat->bind_param('i', $categoria);
        $stmtCat->execute();
        $resultCat = $stmtCat->get_result();
        
        if ($resultCat->num_rows == 0) {
            return "❌ La categoría ID " . $categoria . " no existe. Usa 'categorias' para ver las disponibles.";
        }
        
        $query = "INSERT INTO PRODUCTO (nombre, precio, stock, id_categoria, descripcion) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('sdiis', $nombre, $precio, $stock, $categoria, $descripcion);
        
        if ($stmt->execute()) {
            $id_nuevo = $conexion->insert_id;
            return "✅ Producto agregado exitosamente!\n\n" .
                   "📦 " . $nombre . "\n" .
                   "💰 $" . number_format($precio, 2) . "\n" .
                   "📊 Stock inicial: " . $stock . " unidades\n" .
                   "🆔 ID: " . $id_nuevo;
        }
        return "❌ Error al agregar producto: " . $conexion->error;
    }
    
    // MODIFICAR STOCK
    if (preg_match('/(modificar|cambiar|actualizar)\s+stock\s+(\d+)\s+a\s+(\d+)/i', $mensaje, $matches)) {
        if (!in_array($nivelAcceso, ['administrador', 'gerente'])) {
            return "❌ No tienes permisos para modificar stock.";
        }
        
        $id_producto = intval($matches[2]);
        $nuevo_stock = intval($matches[3]);
        
        // Obtener info del producto
        $queryInfo = "SELECT nombre, stock FROM PRODUCTO WHERE id_producto = ?";
        $stmtInfo = $conexion->prepare($queryInfo);
        $stmtInfo->bind_param('i', $id_producto);
        $stmtInfo->execute();
        $resultInfo = $stmtInfo->get_result();
        
        if ($resultInfo->num_rows == 0) {
            return "❌ No existe un producto con ID " . $id_producto;
        }
        
        $producto = $resultInfo->fetch_assoc();
        $stock_anterior = $producto['stock'];
        
        // Actualizar stock
        $query = "UPDATE PRODUCTO SET stock = ? WHERE id_producto = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('ii', $nuevo_stock, $id_producto);
        
        if ($stmt->execute()) {
            $diferencia = $nuevo_stock - $stock_anterior;
            $emoji = $diferencia > 0 ? '📈' : ($diferencia < 0 ? '📉' : '➡️');
            
            return "✅ Stock actualizado!\n\n" .
                   "📦 " . $producto['nombre'] . "\n" .
                   "📊 Stock anterior: " . $stock_anterior . "\n" .
                   "📊 Stock nuevo: " . $nuevo_stock . "\n" .
                   $emoji . " Diferencia: " . ($diferencia > 0 ? '+' : '') . $diferencia;
        }
        return "❌ Error al actualizar stock.";
    }
    
    // ELIMINAR PRODUCTO
    if (preg_match('/eliminar producto\s+(\d+)/i', $mensaje, $matches)) {
        if ($nivelAcceso !== 'administrador') {
            return "❌ Solo administradores pueden eliminar productos.";
        }
        
        $id_producto = intval($matches[1]);
        
        // Obtener info del producto
        $queryInfo = "SELECT nombre FROM PRODUCTO WHERE id_producto = ?";
        $stmtInfo = $conexion->prepare($queryInfo);
        $stmtInfo->bind_param('i', $id_producto);
        $stmtInfo->execute();
        $resultInfo = $stmtInfo->get_result();
        
        if ($resultInfo->num_rows == 0) {
            return "❌ No existe un producto con ID " . $id_producto;
        }
        
        $producto = $resultInfo->fetch_assoc();
        
        $query = "DELETE FROM PRODUCTO WHERE id_producto = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('i', $id_producto);
        
        if ($stmt->execute()) {
            return "✅ Producto eliminado exitosamente:\n\n🗑️ " . $producto['nombre'];
        }
        return "❌ Error al eliminar producto.";
    }
    
    // ============= CATEGORÍAS =============
    
    if (preg_match('/categorias|categoria|ver categorias/i', $mensaje)) {
        $query = "SELECT C.id_categoria, C.nombre, COUNT(P.id_producto) as total_productos 
                  FROM CATEGORIA C 
                  LEFT JOIN PRODUCTO P ON C.id_categoria = P.id_categoria 
                  GROUP BY C.id_categoria 
                  ORDER BY C.nombre";
        $result = $conexion->query($query);
        
        if ($result->num_rows > 0) {
            $respuesta = "🏷️ CATEGORÍAS DISPONIBLES:\n\n";
            while ($row = $result->fetch_assoc()) {
                $respuesta .= "📂 " . $row['nombre'] . "\n";
                $respuesta .= "   🆔 ID: " . $row['id_categoria'] . "\n";
                $respuesta .= "   📦 " . $row['total_productos'] . " productos\n\n";
            }
            return $respuesta;
        }
        return "No hay categorías registradas.";
    }
    
    // ============= ESTADÍSTICAS Y REPORTES =============
    
    if (preg_match('/estadisticas|reporte|resumen|dashboard/i', $mensaje)) {
        // Productos
        $qProd = "SELECT COUNT(*) as total, 
                  SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) as disponibles,
                  SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as agotados,
                  SUM(CASE WHEN stock <= 5 AND stock > 0 THEN 1 ELSE 0 END) as bajo_stock
                  FROM PRODUCTO";
        $productos = $conexion->query($qProd)->fetch_assoc();
        
        // Clientes
        $qClientes = "SELECT COUNT(*) as total FROM CLIENTE";
        $clientes = $conexion->query($qClientes)->fetch_assoc();
        
        // Categorías
        $qCat = "SELECT COUNT(*) as total FROM CATEGORIA";
        $categorias = $conexion->query($qCat)->fetch_assoc();
        
        // Valor del inventario
        $qValor = "SELECT SUM(precio * stock) as valor_total FROM PRODUCTO";
        $valor = $conexion->query($qValor)->fetch_assoc();
        
        $respuesta = "📊 ESTADÍSTICAS DEL SISTEMA\n";
        $respuesta .= "═══════════════════════════\n\n";
        
        $respuesta .= "📦 PRODUCTOS\n";
        $respuesta .= "   • Total: " . $productos['total'] . "\n";
        $respuesta .= "   • ✅ Disponibles: " . $productos['disponibles'] . "\n";
        $respuesta .= "   • 🔴 Agotados: " . $productos['agotados'] . "\n";
        $respuesta .= "   • ⚠️ Bajo stock: " . $productos['bajo_stock'] . "\n\n";
        
        $respuesta .= "👥 CLIENTES: " . $clientes['total'] . "\n\n";
        $respuesta .= "🏷️ CATEGORÍAS: " . $categorias['total'] . "\n\n";
        
        $respuesta .= "💰 VALOR INVENTARIO\n";
        $respuesta .= "   $" . number_format($valor['valor_total'], 2) . "\n";
        
        return $respuesta;
    }
    
    // TOP PRODUCTOS MÁS CAROS
    if (preg_match('/productos caros|mas caros|top precio/i', $mensaje)) {
        $query = "SELECT nombre, precio, stock FROM PRODUCTO ORDER BY precio DESC LIMIT 5";
        $result = $conexion->query($query);
        
        if ($result->num_rows > 0) {
            $respuesta = "💎 TOP 5 PRODUCTOS MÁS CAROS:\n\n";
            $pos = 1;
            while ($row = $result->fetch_assoc()) {
                $respuesta .= $pos . ". " . $row['nombre'] . "\n";
                $respuesta .= "   💰 $" . number_format($row['precio'], 2) . "\n";
                $respuesta .= "   📊 Stock: " . $row['stock'] . "\n\n";
                $pos++;
            }
            return $respuesta;
        }
        return "No hay productos registrados.";
    }
    
    // ============= AYUDA Y COMANDOS =============
    
    if (preg_match('/ayuda|help|comandos|que puedes hacer/i', $mensaje)) {
        $respuesta = "🤖 ASISTENTE VIRTUAL - COMANDOS\n";
        $respuesta .= "═══════════════════════════════\n\n";
        
        $respuesta .= "🔍 BÚSQUEDA Y CONSULTAS:\n";
        $respuesta .= "• (buscar|busca) producto [nombre]\n";
        $respuesta .= "• precio de [nombre]\n";
        $respuesta .= "• ver productos\n";
        $respuesta .= "• bajo stock\n";
        $respuesta .= "• (buscar|busca) cliente [nombre]\n";
        $respuesta .= "• ver clientes\n";
        $respuesta .= "• categorias\n";
        $respuesta .= "• estadisticas\n";
        $respuesta .= "• productos caros\n\n";
        
        $respuesta .= "👥 GESTIÓN DE CLIENTES:\n";
        $respuesta .= "• (agregar|agrega|añadir) cliente nombre|apellido|email|tel\n\n";
        
        if (in_array($nivelAcceso, ['administrador', 'gerente'])) {
            $respuesta .= "✏️ GESTIÓN DE PRODUCTOS:\n";
            $respuesta .= "• (agregar|agrega|añadir) producto nombre|precio|stock|cat_id|desc\n";
            $respuesta .= "• (modificar|cambiar) stock [id] a [cantidad]\n";
            
            if ($nivelAcceso === 'administrador') {
                $respuesta .= "• eliminar producto [id]\n";
            }
            $respuesta .= "\n";
        }
        
        $respuesta .= "💡 TIP: Escribe tus preguntas de forma natural\n";
        $respuesta .= "Ejemplo: '¿Cuántos productos tengo?'";
        
        return $respuesta;
    }
    
    // SALUDOS
    if (preg_match('/^(hola|buenos dias|buenas tardes|buenas noches|hey|hi|hello)$/i', $mensaje)) {
        $hora = date('H');
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
        
        return "👋 ¡" . $saludo . "! Soy tu asistente virtual.\n\n" .
               "Estoy aquí para ayudarte con el sistema de inventario. " .
               "Puedo darte información sobre productos, clientes, categorías y más.\n\n" .
               "Escribe 'ayuda' para ver todos los comandos disponibles.";
    }
    
    // PREGUNTAS SOBRE CANTIDAD
    if (preg_match('/cuantos productos|cantidad de productos|total productos/i', $mensaje)) {
        $query = "SELECT COUNT(*) as total FROM PRODUCTO";
        $result = $conexion->query($query);
        $data = $result->fetch_assoc();
        
        return "📦 Tienes " . $data['total'] . " productos registrados en el sistema.";
    }
    
    if (preg_match('/cuantos clientes|cantidad de clientes|total clientes/i', $mensaje)) {
        $query = "SELECT COUNT(*) as total FROM CLIENTE";
        $result = $conexion->query($query);
        $data = $result->fetch_assoc();
        
        return "👥 Tienes " . $data['total'] . " clientes registrados.";
    }
    
    // RESPUESTA POR DEFECTO
    return "🤔 No entendí tu solicitud.\n\n" .
           "💡 Escribe 'ayuda' para ver todos los comandos disponibles.\n\n" .
           "También puedes hacer preguntas de forma natural como:\n" .
           "• ¿Cuántos productos tengo?\n" .
           "• Muéstrame los productos con bajo stock\n" .
           "• Busca el cliente Juan";
}

// ============= INTEGRACIÓN CON GEMINI API =============

function consultarGeminiAPI($mensaje, $contexto, $apiKey) {
    $model = getGeminiModel();
    $endpoint = getGeminiEndpoint($model);
    $url = $endpoint . '?key=' . urlencode($apiKey);

    $prompt = $contexto . "\n\nUsuario pregunta: " . $mensaje . "\n\nRespuesta:";

    $data = [
        'contents' => [
            [
                'role' => 'user',
                'parts' => [ ['text' => $prompt] ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 500
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $result = json_decode($response, true);
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            return [
                'text' => $result['candidates'][0]['content']['parts'][0]['text'],
                'httpCode' => 200
            ];
        }
        return [ 'text' => null, 'httpCode' => 200, 'error' => 'Formato de respuesta inesperado' ];
    }

    $raw = $response ? substr($response, 0, 500) : null;
    return [ 'text' => null, 'httpCode' => $httpCode, 'error' => $curlErr ?: 'Error al consultar Gemini', 'raw' => $raw ];
}

// ============= PROCESAMIENTO PRINCIPAL =============

try {
    // API Key de Gemini
    $geminiApiKey = getGeminiApiKey();

    // Intentar primero con Gemini API si hay API key
    $contexto = obtenerContextoSistema($conexion, $nivelAcceso);
    $giaRespuesta = null;
    if (!empty($geminiApiKey)) {
        $giaRespuesta = consultarGeminiAPI($mensaje, $contexto, $geminiApiKey);
    }

    // Si Gemini responde texto válido, usar su respuesta
    if (is_array($giaRespuesta) && isset($giaRespuesta['text']) && $giaRespuesta['text']) {
        echo json_encode([
            'success' => true,
            'message' => $giaRespuesta['text'],
            'source' => 'gemini'
        ]);
    } else {
        // Fallback a procesamiento local
        $respuestaLocal = procesarMensajeLocal($mensaje, $conexion, $nivelAcceso);
        $payload = [
            'success' => true,
            'message' => $respuestaLocal,
            'source' => 'local'
        ];
        // Añadir información de depuración si fallo Gemini
        if (is_array($giaRespuesta) && (empty($geminiApiKey) || !$giaRespuesta['text'])) {
            $payload['debug'] = empty($geminiApiKey) ? 'Gemini API key no configurada' : 'Gemini no devolvió texto';
            if (!empty($giaRespuesta['httpCode'])) $payload['httpCode'] = $giaRespuesta['httpCode'];
            if (!empty($giaRespuesta['error'])) $payload['error'] = $giaRespuesta['error'];
            if (!empty($giaRespuesta['raw'])) $payload['raw'] = $giaRespuesta['raw'];
        }
        echo json_encode($payload);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conexion->close();
?>
