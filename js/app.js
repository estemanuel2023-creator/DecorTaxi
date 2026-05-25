/**
 * DecorTaxi - JavaScript Principal
 */

document.addEventListener('DOMContentLoaded', function() {
    // Inicializar componentes
    initFormValidation();
    initDynamicSelects();
    initRegresotoggle();
    initModals();
    initSidebar();
    initAlerts();
});

/**
 * Validación de formularios
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    showFieldError(field, 'Este campo es obligatorio');
                } else {
                    field.classList.remove('error');
                    hideFieldError(field);
                }
            });
            
            // Validar email
            const emailFields = form.querySelectorAll('[type="email"]');
            emailFields.forEach(field => {
                if (field.value && !isValidEmail(field.value)) {
                    isValid = false;
                    field.classList.add('error');
                    showFieldError(field, 'Ingrese un correo válido');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function showFieldError(field, message) {
    let errorEl = field.parentElement.querySelector('.field-error');
    if (!errorEl) {
        errorEl = document.createElement('span');
        errorEl.className = 'field-error text-danger';
        errorEl.style.fontSize = '0.75rem';
        field.parentElement.appendChild(errorEl);
    }
    errorEl.textContent = message;
}

function hideFieldError(field) {
    const errorEl = field.parentElement.querySelector('.field-error');
    if (errorEl) {
        errorEl.remove();
    }
}

/**
 * Selects dinámicos (Ciudad -> Jefe)
 */
function initDynamicSelects() {
    const ciudadSelect = document.getElementById('ciudad_id');
    const jefeSelect = document.getElementById('jefe_id');
    
    if (ciudadSelect && jefeSelect) {
        ciudadSelect.addEventListener('change', function() {
            const ciudadId = this.value;
            
            if (!ciudadId) {
                jefeSelect.innerHTML = '<option value="">Primero seleccione una ciudad</option>';
                jefeSelect.disabled = true;
                return;
            }
            
            // Cargar jefes de la ciudad
            fetch(`api/get_jefes.php?ciudad_id=${ciudadId}`)
                .then(response => response.json())
                .then(data => {
                    jefeSelect.innerHTML = '<option value="">Seleccione un jefe</option>';
                    data.forEach(jefe => {
                        const option = document.createElement('option');
                        option.value = jefe.id;
                        option.textContent = jefe.nombre;
                        jefeSelect.appendChild(option);
                    });
                    jefeSelect.disabled = false;
                })
                .catch(error => {
                    console.error('Error:', error);
                    jefeSelect.innerHTML = '<option value="">Error al cargar jefes</option>';
                });
        });
    }
}

/**
 * Toggle para viaje de regreso
 */
function initRegresotoggle() {
    const regresoCheckbox = document.getElementById('requiere_regreso');
    const regresoFields = document.getElementById('regreso-fields');
    
    if (regresoCheckbox && regresoFields) {
        regresoCheckbox.addEventListener('change', function() {
            if (this.checked) {
                regresoFields.classList.remove('hidden');
                regresoFields.querySelectorAll('input').forEach(input => {
                    input.required = true;
                });
            } else {
                regresoFields.classList.add('hidden');
                regresoFields.querySelectorAll('input').forEach(input => {
                    input.required = false;
                    input.value = '';
                });
            }
        });
    }
}

/**
 * Modales
 */
function initModals() {
    // Abrir modal
    document.querySelectorAll('[data-modal-target]').forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            const modalId = this.getAttribute('data-modal-target');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        });
    });
    
    // Cerrar modal
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this || e.target.classList.contains('modal-close')) {
                this.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Cerrar con Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                modal.classList.remove('active');
            });
            document.body.style.overflow = '';
        }
    });
}

/**
 * Sidebar móvil
 */
function initSidebar() {
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('active');
        });
        
        if (overlay) {
            overlay.addEventListener('click', function() {
                sidebar.classList.remove('open');
                this.classList.remove('active');
            });
        }
    }
}

/**
 * Auto-ocultar alertas
 */
function initAlerts() {
    const alerts = document.querySelectorAll('.alert[data-auto-dismiss]');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
}

/**
 * Confirmar acciones
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Función para aprobar/rechazar solicitud
 */
function handleDecision(solicitudId, decision) {
    const modal = document.getElementById('decision-modal');
    const form = document.getElementById('decision-form');
    const decisionInput = document.getElementById('decision-type');
    const solicitudInput = document.getElementById('decision-solicitud');
    const title = document.getElementById('decision-title');
    const commentField = document.getElementById('comentario-field');
    
    if (modal && form) {
        decisionInput.value = decision;
        solicitudInput.value = solicitudId;
        
        if (decision === 'aprobada') {
            title.textContent = 'Aprobar Solicitud';
            title.style.color = 'var(--success)';
            commentField.querySelector('label').textContent = 'Comentario (opcional)';
            document.getElementById('comentario_decision').required = false;
        } else {
            title.textContent = 'Rechazar Solicitud';
            title.style.color = 'var(--danger)';
            commentField.querySelector('label').textContent = 'Motivo del rechazo';
            document.getElementById('comentario_decision').required = true;
        }
        
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Ver detalles de solicitud
 */
function viewDetails(solicitudId) {
    fetch(`api/get_solicitud.php?id=${solicitudId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const modal = document.getElementById('details-modal');
                const content = document.getElementById('details-content');
                
                if (modal && content) {
                    content.innerHTML = generateDetailsHTML(data.solicitud);
                    modal.classList.add('active');
                    document.body.style.overflow = 'hidden';
                }
            } else {
                alert('Error al cargar los detalles');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión');
        });
}

function generateDetailsHTML(s) {
    const estadoBadge = {
        'pendiente': 'badge-pending',
        'aprobada': 'badge-approved',
        'rechazada': 'badge-rejected'
    };
    
    return `
        <div class="mb-3">
            <span class="badge ${estadoBadge[s.estado]}">${s.estado}</span>
        </div>
        
        <h4 class="mb-2">Datos del Solicitante</h4>
        <p><strong>Nombre:</strong> ${s.nombre_solicitante}</p>
        <p><strong>Correo:</strong> ${s.correo_solicitante}</p>
        <p><strong>Teléfono:</strong> ${s.telefono_solicitante}</p>
        <p><strong>Área:</strong> ${s.area_solicitante}</p>
        
        <hr class="my-3">
        
        <h4 class="mb-2">Datos del Viaje</h4>
        <p><strong>Origen:</strong> ${s.lugar_origen}</p>
        <p><strong>Destino:</strong> ${s.lugar_destino}</p>
        <p><strong>Fecha ida:</strong> ${s.fecha_ida} a las ${s.hora_ida}</p>
        ${s.requiere_regreso ? `<p><strong>Fecha regreso:</strong> ${s.fecha_regreso} a las ${s.hora_regreso}</p>` : ''}
        <p><strong>Pasajeros:</strong> ${s.num_pasajeros}</p>
        ${s.observaciones ? `<p><strong>Observaciones:</strong> ${s.observaciones}</p>` : ''}
        
        <hr class="my-3">
        
        <h4 class="mb-2">Autorización</h4>
        <p><strong>Ciudad:</strong> ${s.nombre_ciudad}</p>
        <p><strong>Jefe asignado:</strong> ${s.nombre_jefe}</p>
        ${s.nombre_aprobador ? `<p><strong>Decidido por:</strong> ${s.nombre_aprobador}</p>` : ''}
        ${s.fecha_decision ? `<p><strong>Fecha decisión:</strong> ${s.fecha_decision}</p>` : ''}
        ${s.comentario_decision ? `<p><strong>Comentario:</strong> ${s.comentario_decision}</p>` : ''}
        
        <hr class="my-3">
        
        <p class="text-muted"><small>Creado: ${s.fecha_creacion}</small></p>
    `;
}

/**
 * Formatear fecha
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-CO', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

/**
 * Formatear hora
 */
function formatTime(timeString) {
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const hour12 = hour % 12 || 12;
    return `${hour12}:${minutes} ${ampm}`;
}
