<?php

require_once __DIR__ . '/Model.php';

class CrudController
{
    private $key;
    private $model;
    public function __construct()
    {
        Auth::requireRole(array('agent', 'admin'));
        $key = isset($_GET['e']) && is_string($_GET['e']) ? $_GET['e'] : '';
        if (!preg_match('/^[a-z]+$/', $key) || !Model::exists($key)) 
        {
            not_found();
        }
        $this->key   = $key;
        $this->model = new Model($key);
        if (!$this->model->canRead()) 
        {
            $this->deny();
        }
    }

    public function index()
    {
        $spec = $this->model->info();
        //у модель передаємо лише текстові значення (масиви відкидаємо)
        $query = array();
        foreach ($_GET as $name => $value) 
        {
            if (is_string($value)) 
            {
                $query[$name] = $value;
            }
        }
        $filters = array();
        if (!empty($spec['list']['filters'])) 
        {
            foreach ($spec['list']['filters'] as $name => $def) 
            {
                $filters[$name] = array
                (
                    'def'     => $def,
                    'value'   => isset($query[$name]) ? trim($query[$name]) : '',
                    'options' => isset($def['options']) ? $this->model->options($def['options']) : array(),
                );
            }
        }
        render('list', array
        (
            'title'     => $spec['title'],
            'spec'      => $spec,
            'key'       => $this->key,
            'rows'      => $this->model->listRows($query),
            'q'         => isset($query['q']) ? trim($query['q']) : '',
            'filters'   => $filters,
            'canWrite'  => $this->model->canWrite(),
            'canDelete' => $this->model->canDelete(),
        ));
    }

    //додавання
    public function create()
    {
        $this->requireWrite();
        $this->showForm(0, $this->emptyValues(), null);
    }

    public function store()
    {
        $this->requirePost();
        $this->requireWrite();
        $data = $this->model->collect($this->cleanPost());
        try 
        {
            $this->model->insert($data);
        } catch (Exception $ex) {
            $this->showForm(0, $data, DbError::message($ex));
            return;
        }
        flash('ok', 'Запис додано.');
        redirect($this->listUrl());
    }

    public function edit()
    {
        $this->requireWrite();
        $id  = $this->id();
        $row = $this->model->find($id);
        if ($row === null) 
        {
            flash('error', 'Запис не знайдено.');
            redirect($this->listUrl());
        }
        $this->showForm($id, $row, null);
    }

    public function update()
    {
        $this->requirePost();
        $this->requireWrite();
        $id = $this->id();
        if ($this->model->find($id) === null) 
        {
            flash('error', 'Запис не знайдено.');
            redirect($this->listUrl());
        }
        $data = $this->model->collect($this->cleanPost());
        try 
        {
            $this->model->update($id, $data);
        } catch (Exception $ex) 
        {
            $this->showForm($id, $data, DbError::message($ex));
            return;
        }
        flash('ok', 'Зміни збережено.');
        redirect($this->listUrl());
    }

    //видалення
    public function destroy()
    {
        $this->requirePost();
        if (!$this->model->canDelete()) 
        {
            $this->deny();
        }
        $id = $this->id();
        try 
        {
            if ($this->model->delete($id) > 0) 
            {
                flash('ok', 'Запис видалено.');
            } 
            else 
            {
                flash('error', 'Запис не знайдено.');
            }
        } catch (Exception $ex) {
            flash('error', DbError::message($ex));
        }
        redirect($this->listUrl());
    }

    //Форма додавання (id = 0) або редагування
    private function showForm($id, $values, $error)
    {
        $spec = $this->model->info();
        $options = array();
        foreach ($spec['fields'] as $name => $f) 
        {
            if ($f['type'] === 'select') 
            {
                $options[$name] = $this->model->options($f['options']);
            }
        }

        if ($id > 0) 
        {
            $heading = 'Редагування: ' . $spec['single'];
            $formUrl = url('crud', 'update', array('e' => $this->key, 'id' => $id));
        } 
        else 
        {
            $heading = 'Додавання: ' . $spec['single'];
            $formUrl = url('crud', 'store', array('e' => $this->key));
        }

        render('form', array(
            'title'   => $heading,
            'heading' => $heading,
            'spec'    => $spec,
            'key'     => $this->key,
            'values'  => $values,
            'options' => $options,
            'error'   => $error,
            'formUrl' => $formUrl,
            'backUrl' => $this->listUrl(),
        ));
    }

    private function emptyValues()
    {
        $values = array();
        $spec   = $this->model->info();
        foreach ($spec['fields'] as $name => $f) 
        {
            $values[$name] = null;
        }
        return $values;
    }

    //Із POST беруться лише поля таблиці, і лише текстові значення
    private function cleanPost()
    {
        $spec  = $this->model->info();
        $clean = array();
        foreach ($spec['fields'] as $name => $f)
        {
            $clean[$name] = (isset($_POST[$name]) && is_string($_POST[$name])) ? $_POST[$name] : '';
        }
        return $clean;
    }

    //Номер запису з адреси: ціле число від 1, інакше сторінка 404
    private function id()
    {
        $v = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
        if (!ctype_digit($v) || (int)$v < 1)
        {
            not_found();
        }
        return (int)$v;
    }

    //Зміни приймаються лише методом POST із токеном форми
    private function requirePost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') 
        {
            redirect($this->listUrl());
        }
        Csrf::verify();
    }
    private function requireWrite()
    {
        if (!$this->model->canWrite()) 
        {
            $this->deny();
        }
    }

    private function deny()
    {
        http_response_code(403);
        render('error', array('message' => 'Недостатньо прав для цієї дії.'));
        exit;
    }

    private function listUrl()
    {
        return url('crud', 'index', array('e' => $this->key));
    }
}