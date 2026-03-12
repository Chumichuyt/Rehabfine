<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Obtener el ID de la cita (si se proporciona)
$citaId = isset($_GET['cita_id']) ? intval($_GET['cita_id']) : 0;

// Generar un nombre de sala único basado en la cita o en un valor aleatorio
if ($citaId > 0) {
    $roomName = 'rehabfine-cita-' . $citaId;
    $roomTitle = 'Cita #' . $citaId;
} else {
    // Si no hay ID de cita, generar un nombre de sala aleatorio
    $roomName = 'rehabfine-' . $_SESSION['usuario_id'] . '-' . uniqid();
    $roomTitle = 'Consulta Virtual';
}

// Sanitizar el nombre de la sala para asegurarse de que sea válido para Jitsi
$roomName = preg_replace('/[^a-zA-Z0-9-]/', '', $roomName);

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1><?php echo $roomTitle; ?></h1>
            <p class="lead">Bienvenido a tu sesión virtual de fisioterapia</p>
        </div>
        <div class="col-md-4 text-end">
            <button id="copyLinkBtn" class="btn btn-outline-primary">
                <i class="fas fa-copy me-2"></i>Copiar enlace
            </button>
            <a href="<?php echo APP_URL; ?>/pages/mis_citas.php" class="btn btn-outline-secondary ms-2">
                <i class="fas fa-arrow-left me-2"></i>Volver
            </a>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body p-0">
            <!-- Contenedor de Jitsi Meet -->
            <div id="jitsi-container" style="height: 600px;"></div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Instrucciones</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <i class="fas fa-microphone me-2 text-primary"></i>
                            Habilita tu micrófono y cámara cuando se te solicite.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-volume-up me-2 text-primary"></i>
                            Asegúrate de que el volumen esté activado.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-user-plus me-2 text-primary"></i>
                            Puedes invitar a otros compartiendo el enlace de esta página.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-sign-out-alt me-2 text-primary"></i>
                            Para salir, simplemente cierra la ventana o haz clic en el botón "Colgar".
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Notas de la Sesión</h5>
                </div>
                <div class="card-body">
                    <div class="form-floating mb-3">
                        <textarea class="form-control" id="sessionNotes" style="height: 200px;"></textarea>
                        <label for="sessionNotes">Toma notas durante tu sesión...</label>
                    </div>
                    <button id="saveNotesBtn" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Guardar Notas
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts de Jitsi Meet -->
<script src='https://meet.jit.si/external_api.js'></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Configuración de Jitsi Meet
    const domain = 'meet.jit.si';
    const options = {
        roomName: '<?php echo $roomName; ?>',
        width: '100%',
        height: '100%',
        parentNode: document.querySelector('#jitsi-container'),
        userInfo: {
            displayName: '<?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Usuario RehabFine'); ?>'
        },
        configOverwrite: {
            prejoinPageEnabled: false,
            startWithAudioMuted: false,
            startWithVideoMuted: false
        },
        interfaceConfigOverwrite: {
            TOOLBAR_BUTTONS: [
                'microphone', 'camera', 'closedcaptions', 'desktop', 'fullscreen',
                'fodeviceselection', 'hangup', 'profile', 'chat', 'recording',
                'livestreaming', 'etherpad', 'sharedvideo', 'settings', 'raisehand',
                'videoquality', 'filmstrip', 'feedback', 'stats', 'shortcuts',
                'tileview', 'videobackgroundblur', 'download', 'help', 'mute-everyone'
            ],
            SHOW_JITSI_WATERMARK: false,
            SHOW_WATERMARK_FOR_GUESTS: false,
            DEFAULT_BACKGROUND: '#f8f9fa',
            DEFAULT_REMOTE_DISPLAY_NAME: 'Participante',
            TOOLBAR_ALWAYS_VISIBLE: true
        }
    };

    // Inicializar Jitsi Meet
    const api = new JitsiMeetExternalAPI(domain, options);

    // Manejar eventos de Jitsi
    api.addEventListeners({
        videoConferenceJoined: function() {
            console.log('Usuario se ha unido a la videoconferencia');
            // Puedes realizar acciones adicionales cuando el usuario se une
        },
        videoConferenceLeft: function() {
            console.log('Usuario ha dejado la videoconferencia');
            // Redirigir después de un breve retraso
            setTimeout(function() {
                window.location.href = '<?php echo APP_URL; ?>/pages/mis_citas.php';
            }, 1000);
        }
    });

    // Funcionalidad para copiar el enlace
    document.getElementById('copyLinkBtn').addEventListener('click', function() {
        const roomLink = window.location.href;
        navigator.clipboard.writeText(roomLink).then(function() {
            alert('Enlace copiado al portapapeles');
        }).catch(function(err) {
            console.error('Error al copiar el enlace: ', err);
            alert('No se pudo copiar el enlace. Por favor, cópialo manualmente.');
        });
    });

    // Guardar notas (simulado)
    document.getElementById('saveNotesBtn').addEventListener('click', function() {
        const notes = document.getElementById('sessionNotes').value;
        if (notes.trim() !== '') {
            alert('Notas guardadas correctamente');
            // Aquí podrías implementar una llamada AJAX para guardar las notas en la base de datos
        } else {
            alert('Por favor, escribe algunas notas antes de guardar');
        }
    });
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
