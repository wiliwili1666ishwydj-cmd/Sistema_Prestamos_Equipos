-- Solo lectura: cada consulta de violaciones debe devolver cero filas.
SELECT p.id_prestamo FROM prestamos p JOIN equipos e ON e.id_equipo=p.id_equipo WHERE p.estado='Activo' AND e.id_estado_equipo<>2;
SELECT m.id_mantenimiento FROM mantenimientos m JOIN equipos e ON e.id_equipo=m.id_equipo WHERE m.estado='En proceso' AND e.id_estado_equipo<>3;
SELECT d.id_devolucion FROM devoluciones d JOIN prestamos p ON p.id_prestamo=d.id_prestamo WHERE d.id_equipo<>p.id_equipo OR p.estado<>'Finalizado' OR d.fecha_devolucion<p.fecha_entrega;
SELECT s.id_sancion FROM sanciones s JOIN prestamos p ON p.id_prestamo=s.id_prestamo JOIN solicitudes q ON q.id_solicitud=p.id_solicitud WHERE s.id_usuario<>q.id_usuario;
SELECT a.id_alumno FROM alumnos a JOIN usuarios u ON u.id_usuario=a.id_usuario WHERE u.id_rol<>3;
SELECT d.id_docente FROM docentes d JOIN usuarios u ON u.id_usuario=d.id_usuario WHERE u.id_rol<>4;
SELECT p.id_equipo,COUNT(*) FROM prestamos p WHERE p.estado IN ('Activo','Perdido') GROUP BY p.id_equipo HAVING COUNT(*)>1;
SELECT a.id_solicitud,b.id_solicitud FROM solicitudes a JOIN detalle_solicitud da ON da.id_solicitud=a.id_solicitud JOIN detalle_solicitud db ON db.id_equipo=da.id_equipo JOIN solicitudes b ON b.id_solicitud=db.id_solicitud WHERE a.id_solicitud<b.id_solicitud AND a.estado='Autorizada' AND b.estado='Autorizada' AND a.fecha_requerida<=b.fecha_devolucion_estimada AND b.fecha_requerida<=a.fecha_devolucion_estimada;
