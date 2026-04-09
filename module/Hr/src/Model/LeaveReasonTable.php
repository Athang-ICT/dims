<?php
namespace Hr\Model;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;

class LeaveReasonTable extends AbstractTableGateway
{
    protected $table = 'hr_leave_reason';

    public function __construct(Adapter $adapter)
    {
        $this->adapter = $adapter;
    }

    /**
     * Get all leave reasons
     */
    public function getAll()
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->order('id DESC');

        return $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->toArray();
    }

    /**
     * Get single leave reason
     */
    public function get($id)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->where(['id' => $id]);

        return $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->toArray();
    }

    /**
     * Get single column value
     */
    public function getColumn($id, $column)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->columns([$column])
                      ->where(['id' => $id]);

        $result = $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->current();

        return $result ? $result[$column] : null;
    }

    /**
     * Save / update
     */
    public function save($data)
    {
        if (!is_array($data)) {
            $data = $data->toArray();
        }

        $id = isset($data['id']) ? (int)$data['id'] : 0;

        if ($id > 0) {
            $this->update($data, ['id' => $id]);
            return $id;
        }

        $this->insert($data);
        return $this->getLastInsertValue();
    }

    /**
     * Delete
     */
    public function remove($id)
    {
        return $this->delete(['id' => $id]);
    }

    /**
     * Check existence
     */
    public function isPresent($column, $value)
    {
        $result = $this->select([$column => $value])->toArray();
        return count($result) > 0;
    }

    /**
     * Get min value
     */
    public function getMin($column)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->columns(['min' => new Expression("MIN($column)")]);

        $row = $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->current();

        return $row['min'];
    }

    /**
     * Get max value
     */
    public function getMax($column)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->columns(['max' => new Expression("MAX($column)")]);

        $row = $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->current();

        return $row['max'];
    }
}
