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

    //The account and its welcome email are saved together: both, or neither. Returns null when the email is taken
    public function register($name, $email, $password){
        $this->db->startTransaction();
        try {
            $added = $this->db->run($this->queries::add(), [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $id    = $added["rowCount"] > 0 ? (int) $added["lastInsertId"] : null;
            if($id !== null) Queue::add("SendWelcome", ["id" => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $id;
    }
}
