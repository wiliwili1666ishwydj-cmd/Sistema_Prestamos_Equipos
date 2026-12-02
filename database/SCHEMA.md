# Contrato de persistencia
MySQL 8, InnoDB, utf8mb4. PK id_rol,id_carrera,id_categoria,id_marca,id_estado_equipo,id_tipo_incidencia,id_usuario,id_alumno,id_docente,id_equipo,id_solicitud,id_detalle_solicitud,id_prestamo,id_devolucion,id_incidencia,id_mantenimiento,id_sancion,id_evidencia.
roles nombre_rol descripcion; carreras nombre_carrera clave_carrera; categorias_equipo nombre_categoria descripcion; marcas nombre_marca descripcion; estados_equipo nombre_estado descripcion; tipos_incidencia nombre_tipo descripcion.
usuarios nombre apellidos correo usuario contrasena id_rol activo created_at updated_at. alumnos id_usuario numero_control id_carrera semestre grupo telefono. docentes id_usuario departamento telefono.
equipos numero_inventario nombre descripcion id_categoria id_marca modelo numero_serie id_estado_equipo fecha_registro activo.
solicitudes id_usuario folio motivo fecha_solicitud fecha_requerida fecha_devolucion_estimada estado observaciones id_usuario_registro id_usuario_resuelve fecha_resolucion. Estados Pendiente/Autorizada/Rechazada/Atendida.
detalle_solicitud id_solicitud id_equipo observaciones (unique pareja).
prestamos id_solicitud id_equipo id_usuario_entrega fecha_entrega hora_entrega fecha_devolucion_estimada condicion_entrega estado observaciones. Estados Activo/Finalizado/Perdido. activo_equipo generated unique (Activo o Perdido).
devoluciones id_prestamo UNIQUE id_equipo id_usuario_recepcion fecha_devolucion hora_devolucion condicion_devolucion accesorios_devueltos observaciones.
incidencias id_prestamo id_equipo id_tipo_incidencia descripcion gravedad estado observaciones fecha_incidencia id_usuario_registro. Estados Abierta/En seguimiento/Resuelta.
mantenimientos id_equipo id_usuario_registro fecha_inicio fecha_fin descripcion_problema acciones_realizadas responsable costo estado resultado. Estados En proceso/Finalizado. activo_equipo generated unique.
sanciones id_usuario id_prestamo motivo descripcion fecha_sancion tipo_sancion fecha_inicio fecha_fin estado id_usuario_registro.
evidencias id_incidencia nombre_original archivo mime tamano descripcion fecha_registro id_usuario_registro. archivo contiene nombre aleatorio relativo a writable/uploads/evidencias, nunca ruta pública.
IDs fijos catálogo seed: roles 1 Administrador 2 Encargado 3 Alumno 4 Docente; estados equipo 1 Disponible 2 Prestado 3 Mantenimiento 4 Fuera de servicio; tipos incidencia 1 Daño físico 2 Falla de funcionamiento 3 Pérdida 4 Retraso 5 Accesorios faltantes 6 Otro.
Fechas operativas DATE + hora independiente en entrega/devolución; fecha_solicitud, fecha_resolucion, fecha_incidencia, fecha_registro evidencia DATETIME.
Instalación principal: php spark migrate y php spark db:seed DemoSeeder. SQL standalone alternativa, nunca ejecutar ambas instalaciones sobre la misma base.
