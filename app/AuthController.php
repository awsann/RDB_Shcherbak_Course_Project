<?php
class AuthController
{
    public function login()
    {
        if (Auth::check()) 
        {
            redirect(url('crud', 'index', array('e' => 'tour')));
        }
        $error = null;
        $name  = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') 
        {
            Csrf::verify();
            $name     = $this->text('login');
            $password = $this->text('password', false);
            try 
            {
                Auth::login($name, $password);
                redirect(url('crud', 'index', array('e' => 'tour')));
            } catch (Exception $ex) {
                $error = DbError::message($ex);
            }
        }
        render('login', array('error' => $error, 'name' => $name), false);
    }

    //Вихід: лише методом POST із токеном форми
    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') 
        {
            redirect(url('auth', 'login'));
        }
        Csrf::verify();
        Auth::logout();
        flash('ok', 'Ви вийшли з програми.');
        redirect(url('auth', 'login'));
    }

    //Текстове значення з форми (масиви та відсутні поля дають порожній рядок)
    private function text($key, $trim = true)
    {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) 
        {
            return '';
        }
        return $trim ? trim($_POST[$key]) : $_POST[$key];
    }
}