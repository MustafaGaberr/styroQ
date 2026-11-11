<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="productModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form @submit.prevent="form.id ? update() : store()" class="modal-content">
                <div class="modal-header">
                    <h5 v-if="form.id" class="modal-title">{{$t('public.editItem',{item:$t('products.single')})}}</h5>
                    <h5 v-else class="modal-title">{{ $t('public.addNewItem',{item:$t('products.single')}) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                        <span v-if="errors" class="text-danger">{{ errors }}</span>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Product Name (In English)</label>
                        <input v-model="form.name_en" type="text" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_en') }">
                        <has-error :form="form" field="name_en"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Product Name (In Arabic)</label>
                        <input v-model="form.name_ar" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_ar') }">
                        <has-error :form="form" field="name_ar"></has-error>
                    </div> 
                    <div class="col-md-6 mt-3">
                        <label><span class='text-danger'>*</span> Price</label>
                        <input v-model="form.price" type="number" min="0" step="0.001" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('price') }">
                        <has-error :form="form" field="price"></has-error>
                    </div> 
                    <div class="col-md-6 mt-3">
                        <label>Discount</label>
                        <input v-model="form.discount" type="number" min="0" max="100" step="0.01" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('discount') }">
                        <has-error :form="form" field="discount"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label>Final Price</label>
                        <input type="number" disabled :value="Number(form.price - (form.price * form.discount / 100)).toFixed(3)" class="form-control bg-dark-subtle">
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label>Product category</label>
                        <v-select :options="categories" label="name" :reduce="val => val.id" :clearable="false"
                            v-model="form.category_id" class="vselect w-100" :class="{ 'is-invalid': form.errors.has('category_id') }"> 
                        </v-select> 
                        <!-- <input v-model="form.name_ar" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_ar') }"> -->
                        <has-error :form="form" field="category_id"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label>Picture</label>
                        <input type="file" class="form-control" ref="fileupload" @change="onFileChanged($event)" accept="image/*"  
                        capture :class="{ 'is-invalid': form.errors.has('image') }">
                        <has-error :form="form" field="image"></has-error>
                    </div>
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Description (In English)</label>
                        <textarea v-model="form.description_en" type="text" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('description_en') }"></textarea>
                        <has-error :form="form" field="description_en"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Description (In Arabic)</label>
                        <textarea v-model="form.description_ar" type="text" dir="rtl" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('description_ar') }"></textarea>
                        <has-error :form="form" field="description_ar"></has-error>
                    </div>
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
                    <button v-if="form.id" type="submit" class="btn btn-primary" >{{$t('public.edit')}}</button>
                    <button v-else type="submit" class="btn btn-primary" >{{$t('public.save')}}</button>
                </div>
            </form>
        </div>
    </div>
    <!--end::Modal-->
</template>

<script>
import {Form} from 'vform'
import {HasError,AlertErrors} from 'vform/src/components/bootstrap5'

export default {
    components: {HasError,AlertErrors},
    props: ['fetchData','categories'],
    data() {
        return {
            form: new Form({ 
                id:null,name_en:null,name_ar:null,image:null,category_id:null,
                description_en:null,description_ar:null,price:null,discount:0
            }), 
            errors:null,
        };
    }, 
    methods: {
        create(){
            if (this.categories.length == 0) {
                this.$swal.fire({ icon: 'error',title: 'Sorry',text: 'Please add categories first',});
                return;
            }
            this.$refs.fileupload.value = null;

            this.form.reset();
            this.errors=null;
            $('#productModal').modal('show');
        },
        store(){ 
            this.form.post("shop_products").then(({data}) => {
                if(data.success){
                    this.$swal.fire(this.$t('public.done'), "Product has been saved successfully", 'success');
                    this.fetchData();
                    $('#productModal').modal('hide');
                }else{
                    this.$swal.fire({ icon: 'error',title: 'Sorry',text: data.message,}); 
                }
            }).catch((error) => {this.errors=error.response.data.errors_bag})
        },  
        edit(form){ 
            if (this.categories.length == 0) {
                this.$swal.fire({ icon: 'error',title: 'Sorry',text: 'Please add categories first',});
                return;
            }
            this.$refs.fileupload.value = null;

            this.form.fill(form);
            this.form.image = null;
            // console.log(this.form.image );
            
            this.errors=null;
            $('#productModal').modal('show');
        },
        update(){
            this.form.post("update_shop_product/"+this.form.id).then(({data}) => {
                this.fetchData();
                $('#productModal').modal('hide');
            })
        },  
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: this.$t('public.areYouSureToDeleteThisItem',{item:this.$t('products.single')}),
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('shop_products/'+id).then(response => {
                        this.$swal.fire(this.$t('public.done'), this.$t('public.deletedSuccessfully'), 'success');
                        this.fetchData();
                    }).catch(() => {
                        this.$swal.fire({icon: 'error',title: 'Sorry',text: 'An error occurred, please try again',}); 
                    });
                }
            })
        },
        onFileChanged($event) {
            const target = $event.target;
            if (target && target.files) {
                this.form.image = target.files[0];
            }
        },
    },
}
</script>
