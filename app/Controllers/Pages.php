<?php
class Pages extends Controller
{
    public function __construct()
    {

    }

    public function index()
    {
        $data = [
            'title' => 'Welcome to Zero1',
            'description' => 'Best electronic products at the best prices.'
        ];

        $this->view('pages/index', $data);
    }
}
