<div class="row">

    <div class="col-md-6 mb-3">
        <label class="form-label">
            Nom <span style="color:var(--clay);">*</span>
        </label>

        <input type="text"
               name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $propertyType->name ?? '') }}"
               placeholder="Ex : Appartement">

        @error('name')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror
    </div>


    <div class="col-md-6 mb-3">

        <label class="form-label">
            Statut
        </label>

        <select name="status"
                class="form-select">

            <option value="1"
                {{ old('status', $propertyType->status ?? 1)==1 ? 'selected':'' }}>
                Actif
            </option>

            <option value="0"
                {{ old('status', $propertyType->status ?? 1)==0 ? 'selected':'' }}>
                Inactif
            </option>

        </select>

    </div>


    <div class="col-12 mb-3">

        <label class="form-label">
            Description
        </label>

        <textarea name="description"
                  rows="4"
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="Description du type de bien...">{{ old('description', $propertyType->description ?? '') }}</textarea>

        @error('description')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>

</div>
<div class="card border-0 shadow-sm mb-4">

    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-sliders"></i>
            Paramètres spécifiques du type de bien
        </h5>

        <small class="text-muted">
            Ajoutez les informations propres à ce type de bien
            (ex : terrasse, étage, piscine...)
        </small>
    </div>


    <div class="card-body">


        <div id="fields-container">


            @php
                $fields = old('fields', $propertyType->fields ?? []);
            @endphp



            @foreach($fields as $key => $type)

            <div class="row align-items-center mb-3 field-row">


                <div class="col-md-5">

                    <label class="form-label">
                        Nom du champ
                    </label>

                    <input type="text"
                           name="fields[name][]"
                           class="form-control"
                           value="{{ $key }}"
                           placeholder="Ex : surface_terrasse">


                </div>



                <div class="col-md-5">

                    <label class="form-label">
                        Type
                    </label>


                    <select name="fields[type][]"
                            class="form-select">


                        <option value="text"
                        {{ $type=='text'?'selected':'' }}>
                            Texte
                        </option>


                        <option value="integer"
                        {{ $type=='integer'?'selected':'' }}>
                            Nombre entier
                        </option>


                        <option value="decimal"
                        {{ $type=='decimal'?'selected':'' }}>
                            Décimal
                        </option>


                        <option value="boolean"
                        {{ $type=='boolean'?'selected':'' }}>
                            Oui / Non
                        </option>


                        <option value="select"
                        {{ $type=='select'?'selected':'' }}>
                            Liste déroulante
                        </option>


                    </select>


                </div>



                <div class="col-md-2 text-end">


                    <button type="button"
                            class="btn btn-outline-danger remove-field mt-4">

                        <i class="bi bi-trash"></i>

                    </button>


                </div>


            </div>


            @endforeach


        </div>



        <button type="button"
                id="add-field"
                class="btn btn-outline-primary mt-2">

            <i class="bi bi-plus-circle"></i>

            Ajouter un paramètre

        </button>


    </div>

</div>

<div class="mt-4">

    <button class="btn btn-save">
        <i class="bi bi-check-circle"></i>
        Enregistrer
    </button>

</div>
<script>

document.getElementById('add-field')
.addEventListener('click', function(){


let html = `

<div class="row mb-2 field-row">


<div class="col-md-5">

<input type="text"
name="fields[name][]"
class="form-control"
placeholder="Nom du champ">

</div>


<div class="col-md-5">

<select name="fields[type][]"
class="form-select">

<option value="text">
Texte
</option>

<option value="integer">
Nombre entier
</option>

<option value="decimal">
Décimal
</option>

<option value="boolean">
Oui / Non
</option>

<option value="select">
Liste
</option>


</select>

</div>


<div class="col-md-2">

<button type="button"
class="btn btn-danger remove-field">

<i class="bi bi-trash"></i>

</button>

</div>


</div>

`;


document.getElementById('fields-container')
.insertAdjacentHTML('beforeend',html);


});



document.addEventListener('click',function(e){

if(e.target.closest('.remove-field')){

e.target.closest('.field-row').remove();

}

});


</script>
<style>
.property-card-title{
    font-weight:600;
    color:var(--dark);
}


.field-row{
    background:#f8f9fa;
    padding:15px;
    border-radius:10px;
    border:1px solid #e9ecef;
}


.field-row:hover{
    background:#ffffff;
    box-shadow:0 3px 10px rgba(0,0,0,.05);
}


#add-field{
    border-radius:8px;
}
</style>