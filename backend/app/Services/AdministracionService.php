<?php
namespace App\Services;
use App\Models\UsuarioModel;
use App\Models\AlumnoModel;
use App\Models\DocenteModel;
use App\Models\EquipoModel;

class AdministracionService
{
    public function usuario(array $d, ?int $id = null): array
    {
        $m=new UsuarioModel();
        $u=$id ? $m->find($id) : null;
        if ($id && !$u) { throw new OperacionException('Usuario inexistente',404); }
        $d=Validacion::campos($d,['nombre'=>'required|max_length[60]','apellidos'=>'required|max_length[80]','correo'=>'required|valid_email|max_length[100]','usuario'=>'required|alpha_numeric_punct|max_length[50]','id_rol'=>'required|in_list[1,2,3,4]','activo'=>'permit_empty|in_list[0,1]','contrasena'=>'permit_empty|max_length[200]']);
        foreach (['correo','usuario'] as $campo) {
            $q=(new UsuarioModel())->where($campo,$d[$campo]);
            if ($id) { $q->where('id_usuario !=',$id); }
            if ($q->first()) { throw new OperacionException('Usuario o correo ya registrado',409,[$campo=>'Ya está registrado']); }
        }
        if (!$id || !empty($d['contrasena'])) { Validacion::clave($d['contrasena']??''); $d['contrasena']=password_hash($d['contrasena'],PASSWORD_DEFAULT); }
        else { unset($d['contrasena']); }
        if ($u && (int)$u['id_rol']!==(int)$d['id_rol'] && ((new AlumnoModel())->where('id_usuario',$id)->first() || (new DocenteModel())->where('id_usuario',$id)->first())) {
            throw new OperacionException('No cambies el rol de una cuenta con perfil asociado.',409);
        }
        $db=db_connect(); $db->transBegin();
        try {
            $admins=$db->query('SELECT id_usuario FROM usuarios WHERE id_rol=1 AND activo=1 FOR UPDATE')->getResultArray();
            if ($u && (int)$u['id_rol']===1 && $u['activo'] && ((int)$d['id_rol']!==1 || (isset($d['activo']) && !$d['activo'])) && count($admins)<=1) { throw new OperacionException('No puedes desactivar la última cuenta administrativa',409); }
            if ($id) { $m->update($id,$d); } else { $id=(int)$m->insert($d); }
            if (!$db->transStatus()) { throw new OperacionException('Conflicto al guardar el usuario',409); }
            $db->transCommit();
        } catch (\Throwable $e) { $db->transRollback(); throw $e; }
        $r=$m->find($id); unset($r['contrasena']); return $r;
    }
    public function estadoUsuario(int $id,array $d): array
    {
        Validacion::campos($d,['activo'=>'required|in_list[0,1]']);
        $u=(new UsuarioModel())->find($id);
        if (!$u) { throw new OperacionException('Usuario inexistente',404); }
        unset($u['contrasena']); $u['activo']=$d['activo']; return $this->usuario($u,$id);
    }
    public function persona(string $tipo,array $d,?int $id=null): array
    {
        $alumno=$tipo==='alumnos'; $m=$alumno ? new AlumnoModel() : new DocenteModel();
        $rules=['id_usuario'=>'required|is_natural_no_zero'];
        $rules += $alumno ? ['numero_control'=>'required|max_length[20]','id_carrera'=>'required|is_not_unique[carreras.id_carrera]','semestre'=>'required|integer|greater_than[0]|less_than[21]','grupo'=>'permit_empty|max_length[20]','telefono'=>'permit_empty|max_length[20]'] : ['departamento'=>'required|max_length[100]','telefono'=>'permit_empty|max_length[20]'];
        $d=Validacion::campos($d,$rules);
        $u=(new UsuarioModel())->find($d['id_usuario']);
        if (!$u || (int)$u['id_rol']!==($alumno?3:4)) { throw new OperacionException('El rol no corresponde al perfil',422); }
        $pk=$alumno?'id_alumno':'id_docente';
        if ($id && !$m->find($id)) { throw new OperacionException('Perfil inexistente',404); }
        $q=clone $m; $q->where('id_usuario',$d['id_usuario']); if($id){$q->where($pk.' !=',$id);} if($q->first()){throw new OperacionException('La cuenta ya tiene un perfil',409);}
        if($alumno){$q=clone $m;$q->where('numero_control',$d['numero_control']);if($id){$q->where($pk.' !=',$id);}if($q->first()){throw new OperacionException('Número de control repetido',409);}}
        if($id){$m->update($id,$d);}else{$id=(int)$m->insert($d);} return $m->find($id);
    }
    public function equipo(array $d,?int $id=null): array
    {
        $m=new EquipoModel(); $u=$id?$m->find($id):null;
        if($id&&!$u){throw new OperacionException('Equipo inexistente',404);}
        $d=Validacion::campos($d,['numero_inventario'=>'required|max_length[50]','nombre'=>'required|max_length[100]','descripcion'=>'permit_empty|max_length[200]','id_categoria'=>'required|is_not_unique[categorias_equipo.id_categoria]','id_marca'=>'required|is_not_unique[marcas.id_marca]','modelo'=>'permit_empty|max_length[80]','numero_serie'=>'permit_empty|max_length[80]']);
        $d['numero_serie']=empty($d['numero_serie'])?null:$d['numero_serie'];
        foreach(['numero_inventario','numero_serie'] as $campo){if(empty($d[$campo])){continue;}$q=new EquipoModel();$q->where($campo,$d[$campo]);if($id){$q->where('id_equipo !=',$id);}if($q->first()){throw new OperacionException('Inventario o serie ya registrado',409,[$campo=>'Valor duplicado']);}}
        if($id){$m->update($id,$d);}else{$d['id_estado_equipo']=1;$d['activo']=1;$d['fecha_registro']=date('Y-m-d');$id=(int)$m->insert($d);} return $m->find($id);
    }
}
