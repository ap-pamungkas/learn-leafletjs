<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MapController extends Controller
{

    public function index()
    {
        return view('map2');
    }
    public function map_3()
    {
        return view('map3');
    }
    public function map_1()
    {
        return view('map');
    }
    public function map_4()
    {
        return view('map4');
    }

    public function map_5(){
        return view('map6');
    }

    public function mapTerakhir(){
        return view('mapterakhir');
    }
}
