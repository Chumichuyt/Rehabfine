<?php
require_once 'app/controllers/MensajesController.php';
$mensajesController = new MensajesController();
$conversaciones = $mensajesController->obtenerConversaciones();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes - RehabFine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
    <style>
        .chat-container {
            height: calc(100vh - 200px);
            display: flex;
        }
        .conversaciones {
            width: 300px;
            border-right: 1px solid #dee2e6;
            overflow-y: auto;
        }
        .chat-messages {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .messages-container {
            flex-grow: 1;
            overflow-y: auto;
            padding: 1rem;
        }
        .message-input {
            padding: 1rem;
            border-top: 1px solid #dee2e6;
        }
        .conversacion-item {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            cursor: pointer;
        }
        .conversacion-item:hover {
            background-color: #f8f9fa;
        }
        .conversacion-item.active {
            background-color: #e9ecef;
        }
        .message {
            margin-bottom: 1rem;
            max-width: 70%;
        }
        .message.sent {
            margin-left: auto;
        }
        .message.received {
            margin-right: auto;
        }
        .message-content {
            padding: 0.5rem 1rem;
            border-radius: 1rem;
        }
        .message.sent .message-content {
            background-color: #007bff;
            color: white;
        }
        .message.received .message-content {
            background-color: #e9ecef;
        }
    </style>
</head>
<body>
    <?php include 'app/views/includes/header.php'; ?>

    <div class="container-fluid mt-4">
        <h2>Mensajes</h2>
        
        <div class="card mt-4">
            <div class="card-body p-0">
                <div class="chat-container">
                    <div class="conversaciones">
                        <?php foreach ($conversaciones as $conversacion): ?>
                        <div class="conversacion-item" data-id="<?php echo $conversacion['otro_usuario_id']; ?>">
                            <h6 class="mb-0"><?php echo htmlspecialchars($conversacion['nombre_usuario']); ?></h6>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="chat-messages">
                        <div class="messages-container" id="messagesContainer">
                            <!-- Los mensajes se cargarán dinámicamente -->
                        </div>
                        
                        <div class="message-input">
                            <form id="messageForm" class="d-flex">
                                <input type="text" class="form-control me-2" id="messageInput" placeholder="Escribe un mensaje...">
                                <button type="submit" class="btn btn-primary">Enviar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let currentUserId = null;
            const messagesContainer = document.getElementById('messagesContainer');
            const messageForm = document.getElementById('messageForm');
            const messageInput = document.getElementById('messageInput');
            
            // Cargar mensajes de una conversación
            function loadMessages(userId) {
                currentUserId = userId;
                fetch(`api/mensajes.php?usuario_id=${userId}`)
                    .then(response => response.json())
                    .then(messages => {
                        messagesContainer.innerHTML = '';
                        messages.forEach(message => {
                            const messageDiv = document.createElement('div');
                            messageDiv.className = `message ${message.emisor_id == <?php echo $_SESSION['usuario_id']; ?> ? 'sent' : 'received'}`;
                            
                            const messageContent = document.createElement('div');
                            messageContent.className = 'message-content';
                            messageContent.textContent = message.contenido;
                            
                            messageDiv.appendChild(messageContent);
                            messagesContainer.appendChild(messageDiv);
                        });
                        messagesContainer.scrollTop = messagesContainer.scrollHeight;
                    });
            }
            
            // Enviar mensaje
            messageForm.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!currentUserId || !messageInput.value.trim()) return;
                
                const formData = new FormData();
                formData.append('receptor_id', currentUserId);
                formData.append('contenido', messageInput.value.trim());
                
                fetch('api/mensajes.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        messageInput.value = '';
                        loadMessages(currentUserId);
                    }
                });
            });
            
            // Seleccionar conversación
            document.querySelectorAll('.conversacion-item').forEach(item => {
                item.addEventListener('click', function() {
                    document.querySelectorAll('.conversacion-item').forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    loadMessages(this.dataset.id);
                });
            });
            
            // Cargar mensajes cada 5 segundos si hay una conversación activa
            setInterval(() => {
                if (currentUserId) {
                    loadMessages(currentUserId);
                }
            }, 5000);
        });
    </script>
</body>
</html> 