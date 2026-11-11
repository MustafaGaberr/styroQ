<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="shopProductImageModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" :class="{'modal-xl':form.type=='long_text'}" role="document">
            <form @submit.prevent="store" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Image</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label>Image</label>
                        <input type="file" class="form-control" ref="fileupload" @change="onFileChanged($event)" accept="image/*"  
                        capture :class="{ 'is-invalid': form.errors.has('image') }">
                        <has-error :form="form" field="image"></has-error>
                    </div>
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
                    <button type="submit" class="btn btn-primary" >{{$t('public.save')}}</button>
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
    props: ['fetchData'],
    data() {
        return {
            form: new Form({
                id:null,file:null,product_id:null
            }), 
            errors:null,
        };
    }, 
    methods: {
        create(product_id){ 
            this.form.reset();
            this.errors=null;
            this.form.product_id=product_id;
            this.$refs.fileupload.value = null;
            $('#shopProductImageModal').modal('show');
        },
        store(){
            this.form.post("shop_product_images").then(({data}) => {
                this.fetchData();
                $('#shopProductImageModal').modal('hide');
            }).catch((error) => {console.log("Error......")})
        },  
      
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: this.$t('public.areYouSureToDeleteThisItem',{item:this.$t('public.image')}),
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('shop_product_images/'+id).then(response => {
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
                this.form.file = target.files[0];
            }
        },
    },
}
</script>
