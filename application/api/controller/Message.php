<?php

use think\Controller;

class Message extends Controller
{
    public function add(){
        if ($this->request->isPost()) {
            echo 11;
        }
    }
}