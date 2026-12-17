<?php
require_once __DIR__ . '/entities.php';

class Model
{
    private $e;
    private $pdo;

    public function __construct($key)
    {
        $all = entities();
        if (!isset($all[$key])) 
        {
            throw new Exception('Невідома таблиця.');
        }
        $this->e   = $all[$key];
        $this->pdo = Db::pdo();
    }

    //Чи існує таблиця з таким ключем
    public static function exists($key)
    {
        $all = entities();
        return isset($all[$key]);
    }

    public function info()
    {
        return $this->e;
    }

    public function canRead()   { return in_array(Auth::role(), $this->e['read'], true); }
    public function canWrite()  { return in_array(Auth::role(), $this->e['write'], true); }
    public function canDelete() { return in_array(Auth::role(), $this->e['delete'], true); }

    public function listRows($query)
    {
        $list   = $this->e['list'];
        $sql    = $list['sql'];
        $where  = array();
        $params = array();
        $q = isset($query['q']) ? trim((string)$query['q']) : '';
        if ($q !== '' && !empty($list['search'])) 
        {
            $parts = array();
            foreach ($list['search'] as $column) 
            {
                $parts[]  = $column . ' LIKE ?';
                $params[] = '%' . addcslashes($q, '%_\\') . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        if (!empty($list['filters'])) 
        {
            foreach ($list['filters'] as $name => $f) 
            {
                $v = isset($query[$name]) ? trim((string)$query[$name]) : '';
                if ($v === '') 
                {
                    continue;
                }
                if ($f['type'] === 'select' && !ctype_digit($v)) 
                {
                    continue;
                }
                if ($f['type'] === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) 
                {
                    continue;
                }
                $where[]  = $f['where'];
                $params[] = $v;
            }
        }
        if ($where) 
        {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $list['order'];
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find($id)
    {
        $st = $this->pdo->prepare('SELECT * FROM ' . $this->q($this->e['table'])
            . ' WHERE ' . $this->q($this->e['pk']) . ' = ? LIMIT 1');
        $st->execute(array((int)$id));
        $row = $st->fetch();
        return $row ? $row : null;
    }

    public function options($sql)
    {
        $out = array();
        foreach ($this->pdo->query($sql)->fetchAll() as $r) 
        {
            $out[$r['id']] = $r['label'];
        }
        return $out;
    }

    public function collect($post)
    {
        $data = array();
        foreach ($this->e['fields'] as $name => $f) 
        {
            $v = isset($post[$name]) ? trim((string)$post[$name]) : '';
            $data[$name] = ($v === '') ? null : $v;
        }
        return $data;
    }

    public function validate($data)
    {
        foreach ($this->e['fields'] as $name => $f) 
        {
            $v = $data[$name];
            if ($v === null) 
            {
                if (!empty($f['required'])) 
                {
                    throw new Exception('Заповніть поле «' . $f['label'] . '».');
                }
                continue;
            }
            if (!empty($f['maxlength'])) 
            {
                $len = function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : preg_match_all('/./su', $v, $unused);
                if ($len > $f['maxlength']) 
                {
                    throw new Exception('Поле «' . $f['label'] . '» занадто довге (максимум ' . $f['maxlength'] . ' символів).');
                }
            }
        }
    }

    public function insert($data)
    {
        $this->validate($data);
        $cols = array();
        $marks = array();
        foreach (array_keys($this->e['fields']) as $name) 
        {
            $cols[]  = $this->q($name);
            $marks[] = '?';
        }
        $st = $this->pdo->prepare('INSERT INTO ' . $this->q($this->e['table'])
            . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $marks) . ')');
        $st->execute(array_values($data));
        return $this->pdo->lastInsertId();
    }

    public function update($id, $data)
    {
        $this->validate($data);
        $set = array();
        foreach (array_keys($this->e['fields']) as $name) 
        {
            $set[] = $this->q($name) . ' = ?';
        }
        $params   = array_values($data);
        $params[] = (int)$id;
        $st = $this->pdo->prepare('UPDATE ' . $this->q($this->e['table'])
            . ' SET ' . implode(', ', $set) . ' WHERE ' . $this->q($this->e['pk']) . ' = ?');
        $st->execute($params);
        return $st->rowCount();
    }

    public function delete($id)
    {
        $st = $this->pdo->prepare('DELETE FROM ' . $this->q($this->e['table'])
            . ' WHERE ' . $this->q($this->e['pk']) . ' = ?');
        $st->execute(array((int)$id));
        return $st->rowCount();
    }

    private function q($name)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) 
        {
            throw new Exception('Некоректна назва поля.');
        }
        return '`' . $name . '`';
    }
}