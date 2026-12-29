<?php
abstract class User
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    abstract public function folder(): string;

    public function halamanUtama(string $root): string
    {
        return $root . $this->folder() . '/dashboard.php';
    }

    public static function buat(array $data): User
    {
        return $data['peran'] === 'admin' ? new Admin($data) : new Karyawan($data);
    }
}

class Admin extends User
{
    public function folder(): string { return 'admin'; }
}

class Karyawan extends User
{
    public function folder(): string { return 'karyawan'; }
}
