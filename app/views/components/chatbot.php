<!-- Chatbot flotante -->
<div id="chatbot-container">
    <!-- Botón flotante -->
    <button id="chatbot-toggle" class="chatbot-toggle" onclick="toggleChatbot()" title="Asistente Virtual">
        <i class="fas fa-robot"></i>
    </button>

    <!-- Ventana del chat -->
    <div id="chatbot-window" class="chatbot-window chatbot-hidden">
        <div class="chatbot-header">
            <div class="flex items-center gap-2">
                <div class="chatbot-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div>
                    <h3 class="font-bold">Asistente Virtual</h3>
                    <p class="text-xs opacity-75">Powered by Google Gemini AI ✨</p>
                </div>
            </div>
            <div class="chatbot-actions">
                <button onclick="minimizeChatbot()" class="chatbot-minimize" title="Minimizar">
                    <i class="fas fa-minus"></i>
                </button>
                <button onclick="toggleChatbot()" class="chatbot-close" title="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <div id="chatbot-messages" class="chatbot-messages">
            <div class="message bot-message">
                <div class="message-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="message-content">
                    ¡Hola! 👋 Soy tu asistente virtual. ¿En qué puedo ayudarte hoy?
                </div>
            </div>
        </div>

        <div class="chatbot-input-container">
            <input type="text" id="chatbot-input" class="chatbot-input" 
                   placeholder="Escribe tu pregunta..." 
                   onkeypress="handleChatbotKeypress(event)">
            <button onclick="enviarMensajeChatbot()" class="chatbot-send">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>

        <div id="chatbot-typing" class="chatbot-typing chatbot-hidden">
            <div class="typing-indicator">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </div>
</div>

<style>
    /* Ocultación local del componente para evitar colisión con frameworks */
    .chatbot-hidden { display: none !important; }
    #chatbot-container {
        position: fixed;
        bottom: calc(20px + env(safe-area-inset-bottom, 0px));
        right: calc(20px + env(safe-area-inset-right, 0px));
        z-index: 9999;
    }

    .chatbot-toggle {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        font-size: 28px;
        cursor: pointer;
        box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .chatbot-toggle:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 25px rgba(102, 126, 234, 0.6);
    }

    .chatbot-toggle i {
        animation: bounce 2s infinite;
    }

    @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-5px); }
    }

    .chatbot-window {
        position: absolute;
        bottom: 80px;
        right: 0;
        width: 380px;
        height: 550px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: slideUp 0.3s ease-out;
    }

    .dark .chatbot-window {
        background: #1f2937;
        color: white;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .chatbot-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chatbot-actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .chatbot-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .chatbot-minimize, .chatbot-close {
        background: transparent;
        border: none;
        color: white;
        font-size: 20px;
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 4px;
        transition: background 0.2s;
    }

    .chatbot-minimize:hover, .chatbot-close:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    .chatbot-messages {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
        background: #f9fafb;
    }

    .dark .chatbot-messages {
        background: #111827;
    }

    .message {
        display: flex;
        gap: 8px;
        margin-bottom: 16px;
        animation: fadeIn 0.3s ease-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .message-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .bot-message .message-avatar {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .user-message {
        flex-direction: row-reverse;
    }

    .user-message .message-avatar {
        background: #3b82f6;
        color: white;
    }

    .message-content {
        background: white;
        padding: 10px 14px;
        border-radius: 12px;
        max-width: 75%;
        word-wrap: break-word;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .dark .message-content {
        background: #374151;
        color: white;
    }

    .user-message .message-content {
        background: #3b82f6;
        color: white;
    }

    .chatbot-input-container {
        padding: 12px;
        background: white;
        border-top: 1px solid #e5e7eb;
        display: flex;
        gap: 8px;
    }

    .dark .chatbot-input-container {
        background: #1f2937;
        border-top-color: #374151;
    }

    .chatbot-input {
        flex: 1;
        padding: 10px 14px;
        border: 1px solid #e5e7eb;
        border-radius: 20px;
        outline: none;
        font-size: 14px;
        transition: border-color 0.2s;
    }

    .dark .chatbot-input {
        background: #374151;
        border-color: #4b5563;
        color: white;
    }

    .chatbot-input:focus {
        border-color: #667eea;
    }

    .chatbot-send {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s;
    }

    .chatbot-send:hover {
        transform: scale(1.1);
    }

    .chatbot-send:active {
        transform: scale(0.95);
    }

    .chatbot-typing {
        padding: 0 16px 16px;
        background: #f9fafb;
    }

    .dark .chatbot-typing {
        background: #111827;
    }

    .typing-indicator {
        display: flex;
        gap: 4px;
        padding: 10px;
        background: white;
        border-radius: 12px;
        width: fit-content;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .dark .typing-indicator {
        background: #374151;
    }

    .typing-indicator span {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #667eea;
        animation: typing 1.4s infinite;
    }

    .typing-indicator span:nth-child(2) {
        animation-delay: 0.2s;
    }

    .typing-indicator span:nth-child(3) {
        animation-delay: 0.4s;
    }

    @keyframes typing {
        0%, 60%, 100% {
            transform: translateY(0);
            opacity: 0.7;
        }
        30% {
            transform: translateY(-10px);
            opacity: 1;
        }
    }

    /* Estado minimizado */
    .chatbot-window.minimized {
        height: auto;
        width: 320px;
        border-radius: 12px;
    }
    .chatbot-window.minimized .chatbot-messages,
    .chatbot-window.minimized .chatbot-input-container,
    .chatbot-window.minimized #chatbot-typing {
        display: none;
    }

    /* Responsivo */
    @media (max-width: 768px) {
        #chatbot-container {
            bottom: 16px;
            right: 16px;
        }
        .chatbot-window {
            width: min(92vw, 420px);
            height: min(70vh, 560px);
        }
        .chatbot-window.minimized {
            width: min(92vw, 420px);
        }
    }
    @media (orientation: landscape) and (max-width: 768px) {
        .chatbot-window {
            width: min(60vw, 600px);
            height: min(70vh, 480px);
        }
    }
    @media (max-width: 480px) {
        .chatbot-window {
            width: calc(100vw - 24px);
            height: calc(100vh - 160px);
        }
        .chatbot-window.minimized {
            width: calc(100vw - 24px);
        }
        .chatbot-header {
            padding: 12px;
        }
        .chatbot-avatar { width: 32px; height: 32px; font-size: 18px; }
        .message-content { max-width: 85%; }
    }
    @media (max-width: 360px) {
        .chatbot-window {
            width: calc(100vw - 16px);
            height: calc(100vh - 120px);
        }
        .chatbot-input { font-size: 13px; }
        .chatbot-send { width: 36px; height: 36px; }
    }
    @media (min-width: 1200px) {
        .chatbot-window {
            width: 420px;
            height: 600px;
        }
        .chatbot-window.minimized { width: 360px; }
    }

    /* Accesibilidad: reducir animaciones si el usuario lo prefiere */
    @media (prefers-reduced-motion: reduce) {
        .chatbot-toggle i { animation: none; }
        .message { animation: none; }
        .typing-indicator span { animation: none; }
    }
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    // Persistencia en localStorage
    const CHAT_HISTORY_KEY = 'chatbotHistory';
    const CHAT_OPEN_KEY = 'chatbotOpen';
    const CHAT_MINIMIZED_KEY = 'chatbotMinimized';

    function toggleChatbot() {
        const chatbotWindow = document.getElementById('chatbot-window');
        chatbotWindow.classList.toggle('chatbot-hidden');
        const isOpen = !chatbotWindow.classList.contains('chatbot-hidden');
        localStorage.setItem(CHAT_OPEN_KEY, isOpen ? 'true' : 'false');
        
        if (isOpen) {
            document.getElementById('chatbot-input').focus();
        }
    }

    function minimizeChatbot() {
        const chatbotWindow = document.getElementById('chatbot-window');
        chatbotWindow.classList.toggle('minimized');
        const isMin = chatbotWindow.classList.contains('minimized');
        localStorage.setItem(CHAT_MINIMIZED_KEY, isMin ? 'true' : 'false');
    }

    function handleChatbotKeypress(event) {
        if (event.key === 'Enter') {
            enviarMensajeChatbot();
        }
    }

    function enviarMensajeChatbot() {
        const input = document.getElementById('chatbot-input');
        const mensaje = input.value.trim();
        
        if (!mensaje) return;
        
        // Agregar mensaje del usuario
        agregarMensaje(mensaje, 'user');
        input.value = '';
        
        // Mostrar indicador de escritura
        document.getElementById('chatbot-typing').classList.remove('chatbot-hidden');
        
        // Enviar petición AJAX
        $.ajax({
            url: '/InventarioPF/app/controllers/chatbotController.php',
            type: 'POST',
            data: { mensaje: mensaje },
            dataType: 'json',
            success: function(response) {
                document.getElementById('chatbot-typing').classList.add('chatbot-hidden');
                
                console.log('Respuesta del chatbot:', response);
                
                if (response.success) {
                    agregarMensaje(response.message, 'bot');
                } else {
                    // Mostrar mensaje de error más detallado
                    let errorMsg = response.message || 'Lo siento, hubo un error al procesar tu mensaje.';
                    
                    // Si hay información de debug, mostrarla en consola
                    if (response.debug) {
                        console.error('Error del chatbot:', response.debug);
                        if (response.httpCode) console.error('HTTP Code:', response.httpCode);
                        if (response.error) console.error('Detalle:', response.error);
                    }
                    
                    agregarMensaje(errorMsg, 'bot');
                }
            },
            error: function(xhr, status, error) {
                document.getElementById('chatbot-typing').classList.add('chatbot-hidden');
                console.error('Error AJAX:', status, error);
                console.error('Response:', xhr.responseText);
                agregarMensaje('Lo siento, no pude conectarme con el servidor. Por favor, revisa la consola para más detalles.', 'bot');
            }
        });
    }

    function agregarMensaje(texto, tipo) {
        const messagesContainer = document.getElementById('chatbot-messages');
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${tipo}-message`;
        
        const avatarDiv = document.createElement('div');
        avatarDiv.className = 'message-avatar';
        avatarDiv.innerHTML = tipo === 'bot' ? '<i class="fas fa-robot"></i>' : '<i class="fas fa-user"></i>';
        
        const contentDiv = document.createElement('div');
        contentDiv.className = 'message-content';
        // Convertir saltos de línea a <br> y preservar espacios
        contentDiv.innerHTML = texto.replace(/\n/g, '<br>');
        contentDiv.style.whiteSpace = 'pre-wrap';
        
        messageDiv.appendChild(avatarDiv);
        messageDiv.appendChild(contentDiv);
        messagesContainer.appendChild(messageDiv);
        
        // Scroll al final
        messagesContainer.scrollTop = messagesContainer.scrollHeight;

        // Guardar en historial
        try {
            const history = JSON.parse(localStorage.getItem(CHAT_HISTORY_KEY) || '[]');
            history.push({ tipo, texto });
            localStorage.setItem(CHAT_HISTORY_KEY, JSON.stringify(history).slice(0, 50000));
        } catch (e) {
            // Si falla el almacenamiento, lo ignoramos para no romper UX
        }
    }

    function renderHistory() {
        try {
            const history = JSON.parse(localStorage.getItem(CHAT_HISTORY_KEY) || '[]');
            if (Array.isArray(history) && history.length) {
                // Limpiar mensajes actuales excepto el mensaje de bienvenida inicial
                const messagesContainer = document.getElementById('chatbot-messages');
                messagesContainer.innerHTML = '';
                // Mensaje de bienvenida fijo
                agregarMensaje('¡Hola! 👋 Soy tu asistente virtual. ¿En qué puedo ayudarte hoy?', 'bot');
                history.forEach(m => agregarMensaje(m.texto, m.tipo));
            }
        } catch (e) {}
    }

    // Restaurar estado al cargar
    document.addEventListener('DOMContentLoaded', () => {
        try {
            renderHistory();
            const open = localStorage.getItem(CHAT_OPEN_KEY) === 'true';
            const chatbotWindow = document.getElementById('chatbot-window');
            if (open) chatbotWindow.classList.remove('chatbot-hidden');
            const minimized = localStorage.getItem(CHAT_MINIMIZED_KEY) === 'true';
            if (minimized) chatbotWindow.classList.add('minimized');
        } catch (e) {}
    });

    // Función global para limpiar el historial (se usará al cerrar sesión)
    window.clearChatbotStorage = function() {
        localStorage.removeItem(CHAT_HISTORY_KEY);
        localStorage.removeItem(CHAT_OPEN_KEY);
        localStorage.removeItem(CHAT_MINIMIZED_KEY);
    }
</script>
