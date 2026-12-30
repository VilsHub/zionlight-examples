<?php
class ExpensesModel extends Model
{
    private $queries;

    function __construct(Loader $loader){
        parent::__construct($loader);
        $this->queries = $this->loader->loadQueriesBank("expenses");
    }

    public function all($user){
        return Paginator::read($this->db, $this->queries::all(), [$user], 20);
    }
    public function add($user, $cents, $note, $day){
        $id = $this->db->run($this->queries::add(), [$user, $cents, $note, $day])["lastInsertId"];
        return $this->db->getRecord($this->queries::find(), [$id, $user]);
    }
    public function remove($id, $user){
        return $this->db->run($this->queries::remove(), [$id, $user])["rowCount"] > 0;
    }
}
