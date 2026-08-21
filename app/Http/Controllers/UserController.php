<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Unidadadministrativa;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{

    /**
     * Metodo Constuct
     */
public function __construct()
{
    $this->middleware('can:admin.administrador')->only('index', 'edit', 'update', 'create', 'store');
    
}

    /* ---------------------------------------------------------------------------------------------------------------------------------------- */

    public function index()
    {
       // $users = User::paginate();

        $users = User::query()
       ->when(request('search'), function($query){
           return $query->where ('name', 'like', '%'.request('search').'%')
                        ->orWhere('email', 'like', '%'.request('search').'%')
                        ->orWhereHas('unidadadministrativa', function($q){
                         $q->where('unidadejecutora', 'like', '%'.request('search').'%');
                         })->orderBy('name', 'ASC');
        },
        function ($query) {
            $query->orderBy('name', 'ASC');
        })
        
       ->paginate(25);

        return view('user.index', compact('users'))
            ->with('i', (request()->input('page', 1) - 1) * $users->perPage());
    }

    /* ---------------------------------------------------------------------------------------------------------------------------------------- */

    public function create()
    {
        $user = new User();

       // $unidades = Unidadadministrativa::orderBy('unidadejecutora', 'ASC')->pluck('unidadejecutora','id');
        
        $unidades = Unidadadministrativa::select(
            DB::raw("CONCAT(sector,'.',programa,'.',subprograma,'.',proyecto,'.',actividad,' ',unidadejecutora) AS name"),'id')
                ->orderBy('name', 'ASC')
            ->pluck('name', 'id');
        
        return view('user.create', compact('user', 'unidades'));
    }

    /* ---------------------------------------------------------------------------------------------------------------------------------------- */

    public function store(Request $request)
    {
        request()->validate(User::$rules);



        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'unidad_id' => $request->unidad_id,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Usuario Creado Satisfactoriamenete.');
    }

    /* ---------------------------------------------------------------------------------------------------------------------------------------- */

    public function show($id)
    {
        $user = User::find($id);

        return view('user.show', compact('user'));
    }

    /* ---------------------------------------------------------------------------------------------------------------------------------------- */

    public function edit($id)
    {
        $user = User::with('roles')->findOrFail($id);
        $roles = Role::all();

        return view('user.edit', compact('user', 'roles'));
    }

    /* ---------------------------------------------------------------------------------------------------------------------------------------- */
    
    public function update(Request $request, User $user)
    {
        $data = $request->all();

        // Manejo de contraseña opcional
        if (!empty($request->password)) {
            $data['password'] = bcrypt($request->password);
        } else {
            unset($data['password']);
        }

        // Actualiza usuario (sin dañar password si no viene)
        $user->update($data);

        // Sync de roles (evita error si no viene nada)
        $user->roles()->sync($request->roles ?? []);

        return redirect()->route('users.index')
            ->with('success', 'Usuario Editado satisfactoriamente');
    }

    /* ---------------------------------------------------------------------------------------------------------------------------------------- */

    public function destroy($id)
    {
        $user = User::find($id)->delete();

        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully');
    }
}
