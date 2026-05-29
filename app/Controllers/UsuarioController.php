<?php 

namespace App\Controllers;

use App\Models\UsuarioModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UsuarioController extends BaseController
{
    protected $usuarioModel;

    public function __construct() {
        $this->usuarioModel = new UsuarioModel();
    }

    public function index() {
        $data['usuarios'] = $this->usuarioModel->findAll();
        return view('usuarios_view', $data);
    }

    public function importar() {
        $file = $this->request->getFile('excel_file');
        
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON([
                'status' => 'error', 
                'message' => 'El archivo no es válido o no se ha seleccionado ninguno.'
            ]);
        }

        $path = $file->getTempName();
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        $errores = [];
        $correctos = 0;

        foreach ($rows as $index => $row) {
            if ($index === 0) continue; 
            if (empty(array_filter($row))) continue; 

            $fecha_original = $row[7] ?? '';
            $fecha_mysql = '';
            if (!empty($fecha_original)) {
                $fecha_limpia = str_replace('/', '-', trim($fecha_original));
                $dateObj = \DateTime::createFromFormat('d-m-Y', $fecha_limpia);
                if($dateObj) {
                    $fecha_mysql = $dateObj->format('Y-m-d');
                }
            }

            $dataInsert = [
                'dni'              => trim($row[0] ?? ''),
                'nombre'           => trim($row[1] ?? ''),
                'apellido'         => trim($row[2] ?? ''),
                'email'            => trim($row[3] ?? ''),
                'contraseña'       => password_hash(trim($row[4] ?? '123456'), PASSWORD_BCRYPT),
                'telefono'         => trim($row[5] ?? ''),
                'sexo'             => strtoupper(trim($row[6] ?? '')),
                'fecha_nacimiento' => $fecha_mysql,
            ];

            if ($this->usuarioModel->insert($dataInsert) === false) {
                $stringErrores = implode(', ', $this->usuarioModel->errors());
                $errores[] = "Fila " . ($index + 1) . " (DNI: {$dataInsert['dni']}): " . $stringErrores;
            } else {
                $correctos++;
            }
        }

        // 🌟 LÍNEA DE SEGURIDAD: Limpia cualquier residuo de texto en el buffer de PHP antes de responder
        if (ob_get_length()) ob_clean();

        return $this->response->setJSON([
            'status' => 'success',
            'correctos' => $correctos,
            'errores' => $errores
        ]);
    }

    public function actualizar(){
        $id = $this->request->getPost('id');
        $campo = $this->request->getPost('campo');
        $valor = $this->request->getPost('valor');

        if ($campo === 'fecha_nacimiento') {
            $valor_limpio = str_replace('/', '-', trim($valor));
            $dateObj = \DateTime::createFromFormat('d-m-Y', $valor_limpio);
            $valor = $dateObj ? $dateObj->format('Y-m-d') : $valor;
        }
        $dataUpdate = [$campo => $valor];

        if ($this->usuarioModel->update($id, $dataUpdate)) {
            return $this->response->setJSON(['status' => 'success']);
        } else {
            return $this->response->setJSON([
                'status' => 'error', 
                'message' => implode(', ', $this->usuarioModel->errors())
            ]);
        }
    }

    public function eliminar($id) {
        if ($this->usuarioModel->delete($id)) {
            return redirect()->back()->with('mensaje_exito', 'Usuario eliminado correctamente');
        }
    }
}