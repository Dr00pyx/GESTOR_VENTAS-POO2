<?php
declare(strict_types=1);

namespace App\Servicios;

use App\Excepciones\ArchivoInvalidoException;

/**
 * Servicio seguro de carga y validación de imágenes por tipo MIME real (finfo).
 */
final class GestorArchivos
{
    private const TAMANO_MAXIMO_BYTES = 4194304; // 4 MB

    /** @var array<string, string> */
    private const MIMES_PERMITIDOS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly string $directorioImagenes,
        private readonly string $prefijoRutaPublica = 'public/img'
    ) {
    }

    public function subirImagen(array $archivo, string $prefijoNombre = 'img'): string
    {
        $error = (int)($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new ArchivoInvalidoException($this->traducirErrorSubida($error));
        }

        $tmpName = (string)($archivo['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new ArchivoInvalidoException('El archivo recibido no proviene de una carga HTTP válida.');
        }

        $tamano = (int)($archivo['size'] ?? 0);
        if ($tamano <= 0 || $tamano > self::TAMANO_MAXIMO_BYTES) {
            throw new ArchivoInvalidoException('La imagen debe pesar más de 0 bytes y máximo 4 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpName);
        if (!isset(self::MIMES_PERMITIDOS[$mime])) {
            throw new ArchivoInvalidoException('Formato de imagen no permitido. Solo se aceptan JPG, PNG o WEBP.');
        }

        if (!is_dir($this->directorioImagenes) && !@mkdir($this->directorioImagenes, 0775, true)) {
            throw new ArchivoInvalidoException('No se pudo crear el directorio de imágenes en el servidor.');
        }

        $ext = self::MIMES_PERMITIDOS[$mime];
        $nombreSeguro = sprintf('%s_%s_%s.%s', $prefijoNombre, date('YmdHis'), bin2hex(random_bytes(3)), $ext);
        $destino = rtrim($this->directorioImagenes, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $nombreSeguro;

        if (!@move_uploaded_file($tmpName, $destino)) {
            throw new ArchivoInvalidoException('No se pudo guardar el archivo en el servidor. Verifica permisos de escritura en public/img/.');
        }

        return rtrim($this->prefijoRutaPublica, '/') . '/' . $nombreSeguro;
    }

    private function traducirErrorSubida(int $codigoError): string
    {
        return match ($codigoError) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen excede el tamaño máximo permitido por el servidor.',
            UPLOAD_ERR_PARTIAL                        => 'La imagen se subió de forma incompleta. Intenta de nuevo.',
            UPLOAD_ERR_NO_FILE                        => 'No seleccionaste ningún archivo de imagen.',
            default                                   => 'Error técnico al recibir la imagen subida.',
        };
    }
}
