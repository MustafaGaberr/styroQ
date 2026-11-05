<template>
    <layout-default>
        <div class="page-content">
            <div class="container-fluid">
                <ImageModal ref="ImageModal" :fetchData="fetchData"/>
                
                <!-- start page title -->
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0">{{form.product?form.product.name:''}}</h4>
                            <div class="page-title-right">
                                <button tag="button" @click="add()" class="btn btn-success waves-effect waves-light me-2">
                                    + {{$t('public.addSection')}}
                                </button>
                                <button type="button" @click="$refs.ImageModal.create($route.params.product_id)" class="btn btn-success waves-effect waves-light me-2">
                                    <i class="fa-regular fa-images"></i> {{$t('public.addImage')}}
                                </button>
                                <button tag="button" @click="update()" class="btn btn-info waves-effect waves-light me-2">
                                    <i :class="$t('icons.save')"></i> {{$t('public.save')}}
                                </button>
                                <button tag="button" @click="fetchData()" class="btn btn-warning waves-effect waves-light me-2">
                                    <i :class="$t('icons.refresh')"></i> {{$t('public.refresh')}}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- end page title -->
                <div class="row" v-if="images.length"> 
                    <div class="col-md-3 col-6" v-for="image in images">
                        <div class="card">
                            <div class="card-body text-center">
                                <img :src="'/storages/images/products/'+$route.params.product_id+'/'+image.image" class="img-fluid w-100" alt="Responsive image">
                                <p class="my-2">{{image['description_'+$i18n.locale]}}</p>
                                
                                <button type="button" @click="$refs.ImageModal.destroy(image.id)" class="btn btn-outline-danger waves-light mt-2 me-2">
                                    <i class="fa-duotone fa-solid fa-trash"></i> {{$t('public.delete')}}
                                </button>
                                <button type="button" @click="$refs.ImageModal.edit(image)" class="btn btn-outline-info waves-light mt-2">
                                    <i :class="$t('icons.edit')"></i> {{$t('public.edit')}}
                                </button>
                            </div>
                        </div>
                    </div>
                    <!-- end col -->
                </div>
                <!-- end row -->
                <!-- end page title -->
                <div class="row" v-if="form.sections"> 
                    <div class="col-12" v-for="(section, index) in form.sections">
                        <div class="card">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-3 col-6 mt-3">
                                        <div class="row ms-1">
                                            <label class=""> {{$t('products.width')}}</label>
                                            <v-select :options="classes" label="name" :reduce="val => val.id" :clearable="false"
                                                :searchable="false" v-model="form.sections[index].class" class="vselect w-100 p-0" > 
                                            </v-select> 
                                        </div>
                                    </div>    
                                    <div class="col-md-3 col-6 " >
                                        <button @click="deleteSection(index)" type="button" class="btn btn-outline-danger me-2 mt-md-5 mt-5">
                                            <i :class="$t('icons.delete')"></i> {{$t('public.delete')}}
                                        </button>               
                                    </div>    
                                </div>
                                <!-- Nav tabs -->
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-bs-toggle="tab" :href="'#tab-en'+index" role="tab">
                                            <span class="d-block d-sm-none"><i class="fas fa-home"></i></span>
                                            <span class="d-none d-sm-block">English</span>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" :href="'#tab-ar'+index" role="tab">
                                            <span class="d-block d-sm-none"><i class="far fa-user"></i></span>
                                            <span class="d-none d-sm-block">Arabic</span>
                                        </a>
                                    </li>
                                    
                                </ul>
                                
                                <!-- Tab panes -->
                                <div class="tab-content p-3 text-muted">
                                    <div class="tab-pane active" :id="'tab-en'+index" role="tabpane">
                                        <QuillEditor :toolbar="toolbarOptions" v-model:content="form.sections[index].content_en"  contentType="html"/>
                                    </div>
                                    <div class="tab-pane" :id="'tab-ar'+index" role="tabpane">
                                        <QuillEditor :toolbar="toolbarOptions" v-model:content="form.sections[index].content_ar"  contentType="html"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end col -->
                </div>
                <!-- end row -->
            </div>
            <!-- container-fluid -->
        </div>
    </layout-default>
</template>
<script>
import LayoutDefault from '../../layouts/App.vue';
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import ImageModal from '../../Components/Modals/Product/Image.vue';
import {Form} from 'vform'

///////////////////////////////
export default {
    components: { LayoutDefault,QuillEditor,ImageModal },
    data() {
        return { 
            form: new Form({
                product: null,
                sections: [],
            }),
            images: [],
            classes: [
            {id: 'col-md-6',name:'Width 50%'},
            {id: 'col-md-12',name:'Width 100%'},
            ],
            languages: [
            {id: 'en',name:'English'},
            {id: 'ar',name:'Arabic'},
            ],
            language: 'en',
            product: null,
            loader: false,
            toolbarOptions :[
            ['bold', 'italic', 'underline'],
            [{ 'list': 'ordered'}, { 'list': 'bullet' }],
            [{ 'script': 'sub'}, { 'script': 'super' }], 
            [{ 'direction': 'rtl' },{ 'direction': 'ltr' }], 
            [{ 'size': ['small', false, 'large', 'huge'] }],
            [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
            [{ 'color': [] }, { 'background': [] }], 
            [{ 'align': [] }],
            ['clean'] ,
            ],
        }
    },
    created() {
        this.fetchData();
    },
    methods: {
        fetchData() {
            this.product = null;
            this.loader = true;
            this.$axios.get('products/'+this.$route.params.product_id+'/edit').then(({ data }) => {
                this.form.product = data.success.product;
                this.images = data.success.images;
                this.form.sections = data.success.sections;
            }).finally(() => this.loader = false);
        },
        update() {
            this.loader = true;
            this.form.put('update_sections/'+this.$route.params.product_id).then(({ data }) => {
                this.$swal.fire('success',"Product Updated Successfully","success");
            }).finally(() => {this.fetchData();this.loader = false});
        },
        deleteSection(index) {
            this.form.sections.splice(index, 1);
        },
        add() {
            this.form.sections.push({
                product_id: this.$route.params.product_id,
                type: 'text',
                class: 'col-md-12',
                content_en: '',
                content_ar: '',
            });
        },
    },
}
</script>
