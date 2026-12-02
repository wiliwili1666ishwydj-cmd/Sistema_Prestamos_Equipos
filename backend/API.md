# Contrato API local
Todas las respuestas JSON: {success,message,data,errors?}. GET /api/csrf -> data {token,header}; enviar token en header X-CSRF-TOKEN. Cookies credentials include. POST /api/login {usuario,contrasena}; GET /api/me -> usuario con id_usuario,nombre,apellidos,id_rol,rol. POST /api/logout.
GET/POST /api/usuarios, GET/PUT /api/usuarios/{id}, PATCH /api/usuarios/{id}/estado {activo}.
GET/POST /api/alumnos y /api/docentes; PUT /api/alumnos/{id}, /api/docentes/{id}.
GET/POST /api/carreras, /api/categorias, /api/marcas; PUT/DELETE /api/{catalogo}/{id}. GET /api/catalogos -> {roles,carreras,categorias,marcas,estados,tipos_incidencia}.
GET/POST /api/equipos; GET/PUT /api/equipos/{id}; PATCH /api/equipos/{id}/estado {activo}. GET /api/disponibilidad filtros busqueda,id_categoria,id_marca,id_estado_equipo,fecha_requerida,fecha_devolucion_estimada.
GET/POST /api/solicitudes body {equipos:[id],motivo,fecha_requerida,fecha_devolucion_estimada,id_usuario?}; GET /api/solicitudes/{id} -> encabezado y equipos; POST /api/solicitudes/estado {id_solicitud,decision:Autorizada|Rechazada,observaciones}.
GET/POST /api/prestamos body {id_solicitud,condicion_entrega}; GET/POST /api/devoluciones body {id_prestamo,id_equipo,condicion_devolucion,accesorios_devueltos,observaciones,resultado:Bueno|Danado|Perdido}.
GET/POST /api/incidencias {id_prestamo,id_equipo,id_tipo_incidencia,descripcion,gravedad?}; PUT /api/incidencias/{id} {estado,observaciones,descripcion}.
GET /api/evidencias? id_incidencia; POST /api/evidencias FormData id_incidencia,archivo,descripcion; GET /api/evidencias/{id}/archivo.
GET/POST /api/mantenimientos {id_equipo,descripcion_problema}; PUT /api/mantenimientos/{id} {acciones_realizadas,estado:Finalizado,apto:boolean}.
GET/POST /api/sanciones {id_usuario,id_prestamo,tipo_sancion,motivo,descripcion}.
GET /api/dashboard -> contadores,graficas,actividad. GET /api/reportes?tipo=inventario|solicitudes|prestamos|devoluciones|incidencias|sanciones|mantenimientos&fecha_inicio&fecha_fin&id_usuario&id_equipo&id_categoria&estado -> {registros,total}; mismos filtros /api/reportes/pdf y /api/reportes/excel.
Listas en data como array salvo disponibilidad data array con disponible_periodo boolean y estado/nombre_categoria/nombre_marca. IDs/atributos corresponden al SQL original; roles 1 Administrador,2 Encargado,3 Alumno,4 Docente. Dashboard graficas {equipos_estado,solicitudes_estado,incidencias_tipo,prestamos_periodo,categorias} arrays {nombre,total}; contadores objeto valores numéricos.
