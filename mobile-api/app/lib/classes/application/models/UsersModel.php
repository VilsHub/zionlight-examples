<?php
class UsersModel extends Model
{
    private $queries;

    function __construct(Loader $loader){
        parent::__construct($loader);
        $this->queries = $this->loader->loadQueriesBank("users");
    }

    public function find($id){
        return $this->db->getRecord($this->queries::find(), [$id]);
    }
    public function findByEmail($email){
        return $this->db->getRecord($this->queries::findByEmail(), [$email]);
    }
    public function add($name, $email, $password){ //returns null when the email is taken
        $added = $this->db->run($this->queries::add(), [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        return $added["rowCount"] > 0 ? (int) $added["lastInsertId"] : null;
    }
}
