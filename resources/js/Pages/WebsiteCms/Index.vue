<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Website CMS &amp; Storefront Content</h1>
          <p class="text-sm text-slate-500 mt-1">Manage Hero Banners, Client Logos, Testimonials, FAQs, City SEO Pages, and Blog Articles for uniqueworldmart.com.</p>
        </div>
        <button
          v-if="can('marketing', 'create')"
          type="button"
          @click="openCreateModal"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-semibold rounded-xl text-xs transition-all shadow-md shadow-sky-600/20"
        >
          <Plus class="w-4 h-4" />
          <span>Add {{ activeTabLabel }}</span>
        </button>
      </div>

      <!-- Tabs Bar -->
      <div class="flex flex-wrap gap-2 bg-white border border-slate-200 rounded-2xl p-2 shadow-2xs">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          @click="activeTab = tab.id"
          :class="[
            'px-3.5 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-2',
            activeTab === tab.id
              ? 'bg-sky-600 text-white shadow-sm'
              : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
          ]"
        >
          <span>{{ tab.label }}</span>
          <span
            :class="[
              'px-1.5 py-0.5 rounded-full text-[10px] font-bold',
              activeTab === tab.id ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600',
            ]"
          >
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- TAB 1: Hero Banners -->
      <div v-if="activeTab === 'banners'" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
        <div v-if="banners.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="item in banners" :key="item.id" class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/50 flex flex-col">
            <div class="h-40 bg-slate-100 relative overflow-hidden">
              <img v-if="item.image_path" :src="`/storage/${item.image_path}`" :alt="item.title" class="w-full h-full object-cover" />
              <span
                :class="[
                  'absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full text-[10px] font-bold',
                  item.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600',
                ]"
              >
                {{ item.is_active ? 'Active' : 'Inactive' }}
              </span>
            </div>
            <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between gap-2">
                  <h3 class="font-bold text-slate-900 text-sm">{{ item.title }}</h3>
                  <span class="text-[10px] font-mono text-slate-400">Order: {{ item.sort_order }}</span>
                </div>
                <p v-if="item.subtitle" class="text-xs text-slate-600 mt-1 line-clamp-2">{{ item.subtitle }}</p>
                <p v-if="item.cta_text" class="text-[11px] text-sky-700 font-semibold mt-2">
                  CTA: {{ item.cta_text }} → <span class="font-mono text-slate-500">{{ item.cta_url || '/' }}</span>
                </p>
              </div>
              <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/70">
                <button v-if="can('marketing', 'update')" type="button" @click="openEditModal(item)" class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold">Edit</button>
                <button v-if="can('marketing', 'delete')" type="button" @click="deleteItem('banners', item.id, item.title)" class="px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold">Delete</button>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-12 text-xs text-slate-400 italic">No hero banners added yet.</div>
      </div>

      <!-- TAB 2: Client Logos -->
      <div v-if="activeTab === 'clients'" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
        <div v-if="clients.length" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
          <div v-for="item in clients" :key="item.id" class="border border-slate-200 rounded-2xl p-4 bg-slate-50/40 flex flex-col justify-between space-y-3">
            <div class="space-y-2">
              <div class="h-20 bg-white border border-slate-100 rounded-xl flex items-center justify-center p-2">
                <img v-if="item.logo_path" :src="`/storage/${item.logo_path}`" :alt="item.name" class="max-h-16 max-w-full object-contain" />
              </div>
              <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-slate-900 text-xs truncate">{{ item.name }}</span>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', item.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600']">
                  {{ item.is_active ? 'Active' : 'Hidden' }}
                </span>
              </div>
              <p v-if="item.website_url" class="text-[10px] text-sky-600 truncate">{{ item.website_url }}</p>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/70">
              <button v-if="can('marketing', 'update')" type="button" @click="openEditModal(item)" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold">Edit</button>
              <button v-if="can('marketing', 'delete')" type="button" @click="deleteItem('clients', item.id, item.name)" class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold">Delete</button>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-12 text-xs text-slate-400 italic">No client logos added yet.</div>
      </div>

      <!-- TAB 3: Testimonials -->
      <div v-if="activeTab === 'testimonials'" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-3">
        <div v-if="testimonials.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="item in testimonials" :key="item.id" class="border border-slate-200 rounded-2xl p-4 bg-slate-50/40 flex flex-col justify-between space-y-3">
            <div>
              <div class="flex items-center justify-between gap-2 mb-2">
                <div class="text-amber-500 text-xs font-bold">{{ '★'.repeat(item.rating || 5) }}</div>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', item.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600']">
                  {{ item.is_active ? 'Active' : 'Hidden' }}
                </span>
              </div>
              <p class="text-xs text-slate-700 italic">"{{ item.quote }}"</p>
              <div class="mt-3">
                <p class="font-bold text-slate-900 text-xs">{{ item.client_name }}</p>
                <p class="text-[11px] text-slate-500">{{ [item.designation, item.company_name].filter(Boolean).join(', ') }}</p>
              </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/70">
              <button v-if="can('marketing', 'update')" type="button" @click="openEditModal(item)" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold">Edit</button>
              <button v-if="can('marketing', 'delete')" type="button" @click="deleteItem('testimonials', item.id, item.client_name)" class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold">Delete</button>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-12 text-xs text-slate-400 italic">No testimonials added yet.</div>
      </div>

      <!-- TAB 4: FAQs -->
      <div v-if="activeTab === 'faqs'" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-3">
        <div v-if="faqs.length" class="space-y-3">
          <div v-for="item in faqs" :key="item.id" class="border border-slate-200 rounded-2xl p-4 bg-slate-50/40 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div class="space-y-1 flex-1">
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 bg-sky-50 text-sky-800 border border-sky-200 rounded-full text-[10px] font-bold">{{ item.category }}</span>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', item.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600']">
                  {{ item.is_active ? 'Active' : 'Hidden' }}
                </span>
                <span class="text-[10px] font-mono text-slate-400">Order: {{ item.sort_order }}</span>
              </div>
              <h4 class="font-bold text-slate-900 text-xs pt-1">{{ item.question }}</h4>
              <p class="text-xs text-slate-600">{{ item.answer }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button v-if="can('marketing', 'update')" type="button" @click="openEditModal(item)" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold">Edit</button>
              <button v-if="can('marketing', 'delete')" type="button" @click="deleteItem('faqs', item.id, item.question)" class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold">Delete</button>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-12 text-xs text-slate-400 italic">No FAQs added yet.</div>
      </div>

      <!-- TAB 5: City SEO Pages -->
      <div v-if="activeTab === 'city-pages'" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-3">
        <div v-if="cityPages.length" class="space-y-3">
          <div v-for="item in cityPages" :key="item.id" class="border border-slate-200 rounded-2xl p-4 bg-slate-50/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="space-y-1">
              <div class="flex items-center gap-2">
                <span class="font-bold text-slate-900 text-sm">{{ item.city_name }}</span>
                <span class="font-mono text-[11px] text-sky-700">/corporate-gifts/{{ item.slug }}</span>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', item.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600']">
                  {{ item.is_active ? 'Active' : 'Draft' }}
                </span>
              </div>
              <p class="text-xs text-slate-700 font-medium">{{ item.h1_title }}</p>
              <p v-if="item.meta_description" class="text-[11px] text-slate-500 line-clamp-1">{{ item.meta_description }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button v-if="can('marketing', 'update')" type="button" @click="openEditModal(item)" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold">Edit</button>
              <button v-if="can('marketing', 'delete')" type="button" @click="deleteItem('city-pages', item.id, item.city_name)" class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold">Delete</button>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-12 text-xs text-slate-400 italic">No city SEO landing pages added yet.</div>
      </div>

      <!-- TAB 6: Blogs -->
      <div v-if="activeTab === 'blogs'" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-3">
        <div v-if="blogs.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="item in blogs" :key="item.id" class="border border-slate-200 rounded-2xl p-4 bg-slate-50/40 flex flex-col justify-between space-y-3">
            <div class="space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span class="font-mono text-[10px] text-sky-700">/blog/{{ item.slug }}</span>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold', item.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600']">
                  {{ item.is_active ? 'Published' : 'Draft' }}
                </span>
              </div>
              <h4 class="font-bold text-slate-900 text-sm">{{ item.title }}</h4>
              <p v-if="item.excerpt" class="text-xs text-slate-600 line-clamp-2">{{ item.excerpt }}</p>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/70">
              <button v-if="can('marketing', 'update')" type="button" @click="openEditModal(item)" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold">Edit</button>
              <button v-if="can('marketing', 'delete')" type="button" @click="deleteItem('blogs', item.id, item.title)" class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold">Delete</button>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-12 text-xs text-slate-400 italic">No blog articles added yet.</div>
      </div>

      <!-- Shared Create / Edit Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl space-y-4 border border-slate-100">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">
              {{ isEditing ? `Edit ${activeTabLabel}` : `Add ${activeTabLabel}` }}
            </h3>
            <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
          </div>

          <form @submit.prevent="submitModal" class="space-y-4 text-xs">
            <div v-if="Object.keys(activeForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 space-y-0.5">
              <p v-for="(msg, field) in activeForm.errors" :key="field">• {{ msg }}</p>
            </div>

            <!-- Banner Fields -->
            <template v-if="activeTab === 'banners'">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Banner Title *</label>
                <input v-model="bannerForm.title" type="text" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Subtitle</label>
                <textarea v-model="bannerForm.subtitle" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">CTA Text</label>
                  <input v-model="bannerForm.cta_text" type="text" placeholder="Explore Collection" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">CTA URL</label>
                  <input v-model="bannerForm.cta_url" type="text" placeholder="/products" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Banner Image {{ isEditing ? '(Optional on edit)' : '*' }} (JPG/PNG/WebP, max 2MB)</label>
                <input type="file" accept="image/jpeg,image/png,image/webp" :required="!isEditing" @change="e => bannerForm.image = e.target.files?.[0] || null" class="w-full text-xs" />
              </div>
              <div class="grid grid-cols-2 gap-3 items-center">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Sort Order</label>
                  <input v-model.number="bannerForm.sort_order" type="number" min="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <label class="inline-flex items-center gap-2 pt-4 font-semibold text-slate-700 cursor-pointer">
                  <input v-model="bannerForm.is_active" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                  <span>Active on Website</span>
                </label>
              </div>
            </template>

            <!-- Client Fields -->
            <template v-if="activeTab === 'clients'">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Client Company Name *</label>
                <input v-model="clientForm.name" type="text" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Website URL (Optional)</label>
                <input v-model="clientForm.website_url" type="url" placeholder="https://example.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Client Logo {{ isEditing ? '(Optional on edit)' : '*' }} (JPG/PNG/WebP, max 2MB)</label>
                <input type="file" accept="image/jpeg,image/png,image/webp" :required="!isEditing" @change="e => clientForm.logo = e.target.files?.[0] || null" class="w-full text-xs" />
              </div>
              <div class="grid grid-cols-2 gap-3 items-center">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Sort Order</label>
                  <input v-model.number="clientForm.sort_order" type="number" min="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <label class="inline-flex items-center gap-2 pt-4 font-semibold text-slate-700 cursor-pointer">
                  <input v-model="clientForm.is_active" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                  <span>Active on Website</span>
                </label>
              </div>
            </template>

            <!-- Testimonial Fields -->
            <template v-if="activeTab === 'testimonials'">
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Client Name *</label>
                  <input v-model="testimonialForm.client_name" type="text" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Designation</label>
                  <input v-model="testimonialForm.designation" type="text" placeholder="Procurement Head" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Company</label>
                  <input v-model="testimonialForm.company_name" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Testimonial Quote *</label>
                <textarea v-model="testimonialForm.quote" rows="3" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
              </div>
              <div class="grid grid-cols-3 gap-3 items-center">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Rating (1-5)</label>
                  <input v-model.number="testimonialForm.rating" type="number" min="1" max="5" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Sort Order</label>
                  <input v-model.number="testimonialForm.sort_order" type="number" min="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <label class="inline-flex items-center gap-2 pt-4 font-semibold text-slate-700 cursor-pointer">
                  <input v-model="testimonialForm.is_active" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                  <span>Active</span>
                </label>
              </div>
            </template>

            <!-- FAQ Fields -->
            <template v-if="activeTab === 'faqs'">
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Category *</label>
                  <input v-model="faqForm.category" type="text" required placeholder="MOQ & Pricing / Branding / Delivery" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Sort Order</label>
                  <input v-model.number="faqForm.sort_order" type="number" min="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Question *</label>
                <input v-model="faqForm.question" type="text" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Answer *</label>
                <textarea v-model="faqForm.answer" rows="4" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
              </div>
              <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                <input v-model="faqForm.is_active" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                <span>Active on Website</span>
              </label>
            </template>

            <!-- City Page Fields -->
            <template v-if="activeTab === 'city-pages'">
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">City Name *</label>
                  <input v-model="cityForm.city_name" type="text" required placeholder="Pune" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">URL Slug (Auto if empty)</label>
                  <input v-model="cityForm.slug" type="text" placeholder="pune" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">H1 Page Title *</label>
                <input v-model="cityForm.h1_title" type="text" required placeholder="Corporate Gifting & Custom Apparel in Pune" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Meta Title</label>
                  <input v-model="cityForm.meta_title" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Meta Description</label>
                  <input v-model="cityForm.meta_description" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Intro Content (Basic HTML allowed)</label>
                <textarea v-model="cityForm.intro_html" rows="4" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono"></textarea>
              </div>
              <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                <input v-model="cityForm.is_active" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                <span>Published</span>
              </label>
            </template>

            <!-- Blog Fields -->
            <template v-if="activeTab === 'blogs'">
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Article Title *</label>
                  <input v-model="blogForm.title" type="text" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">URL Slug (Auto if empty)</label>
                  <input v-model="blogForm.slug" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Excerpt</label>
                <textarea v-model="blogForm.excerpt" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Article Body (Basic HTML allowed) *</label>
                <textarea v-model="blogForm.body_html" rows="5" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono"></textarea>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Meta Title</label>
                  <input v-model="blogForm.meta_title" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Meta Description</label>
                  <input v-model="blogForm.meta_description" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Featured Image (JPG/PNG/WebP, max 2MB)</label>
                <input type="file" accept="image/jpeg,image/png,image/webp" @change="e => blogForm.featured_image = e.target.files?.[0] || null" class="w-full text-xs" />
              </div>
              <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                <input v-model="blogForm.is_active" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                <span>Published on Website</span>
              </label>
            </template>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="activeForm.processing" class="px-5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-semibold rounded-xl shadow-md">
                {{ activeForm.processing ? 'Saving...' : (isEditing ? 'Save Changes' : 'Create') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Plus } from 'lucide-vue-next';

const props = defineProps({
  banners: { type: Array, default: () => [] },
  clients: { type: Array, default: () => [] },
  testimonials: { type: Array, default: () => [] },
  faqs: { type: Array, default: () => [] },
  cityPages: { type: Array, default: () => [] },
  blogs: { type: Array, default: () => [] },
});

const { can } = usePermissions();
const activeTab = ref('banners');
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const tabs = computed(() => [
  { id: 'banners', label: 'Hero Banners', singular: 'Hero Banner', count: props.banners.length },
  { id: 'clients', label: 'Client Logos', singular: 'Client Logo', count: props.clients.length },
  { id: 'testimonials', label: 'Testimonials', singular: 'Testimonial', count: props.testimonials.length },
  { id: 'faqs', label: 'FAQs', singular: 'FAQ', count: props.faqs.length },
  { id: 'city-pages', label: 'City SEO Pages', singular: 'City SEO Page', count: props.cityPages.length },
  { id: 'blogs', label: 'Blogs', singular: 'Blog Article', count: props.blogs.length },
]);

const activeTabLabel = computed(() => tabs.value.find(t => t.id === activeTab.value)?.singular || 'Item');

const bannerForm = useForm({ title: '', subtitle: '', cta_text: '', cta_url: '', sort_order: 0, is_active: true, image: null });
const clientForm = useForm({ name: '', website_url: '', sort_order: 0, is_active: true, logo: null });
const testimonialForm = useForm({ client_name: '', designation: '', company_name: '', quote: '', rating: 5, sort_order: 0, is_active: true });
const faqForm = useForm({ category: 'General', question: '', answer: '', sort_order: 0, is_active: true });
const cityForm = useForm({ city_name: '', slug: '', h1_title: '', meta_title: '', meta_description: '', intro_html: '', is_active: true });
const blogForm = useForm({ title: '', slug: '', excerpt: '', body_html: '', meta_title: '', meta_description: '', is_active: true, featured_image: null });

const formMap = {
  banners: bannerForm,
  clients: clientForm,
  testimonials: testimonialForm,
  faqs: faqForm,
  'city-pages': cityForm,
  blogs: blogForm,
};

const activeForm = computed(() => formMap[activeTab.value]);

const openCreateModal = () => {
  isEditing.value = false;
  editingId.value = null;
  activeForm.value.reset();
  activeForm.value.clearErrors();
  showModal.value = true;
};

const openEditModal = (item) => {
  isEditing.value = true;
  editingId.value = item.id;
  const f = activeForm.value;
  f.clearErrors();

  if (activeTab.value === 'banners') {
    f.title = item.title || '';
    f.subtitle = item.subtitle || '';
    f.cta_text = item.cta_text || '';
    f.cta_url = item.cta_url || '';
    f.sort_order = Number(item.sort_order ?? 0);
    f.is_active = Boolean(item.is_active);
    f.image = null;
  } else if (activeTab.value === 'clients') {
    f.name = item.name || '';
    f.website_url = item.website_url || '';
    f.sort_order = Number(item.sort_order ?? 0);
    f.is_active = Boolean(item.is_active);
    f.logo = null;
  } else if (activeTab.value === 'testimonials') {
    f.client_name = item.client_name || '';
    f.designation = item.designation || '';
    f.company_name = item.company_name || '';
    f.quote = item.quote || '';
    f.rating = Number(item.rating ?? 5);
    f.sort_order = Number(item.sort_order ?? 0);
    f.is_active = Boolean(item.is_active);
  } else if (activeTab.value === 'faqs') {
    f.category = item.category || 'General';
    f.question = item.question || '';
    f.answer = item.answer || '';
    f.sort_order = Number(item.sort_order ?? 0);
    f.is_active = Boolean(item.is_active);
  } else if (activeTab.value === 'city-pages') {
    f.city_name = item.city_name || '';
    f.slug = item.slug || '';
    f.h1_title = item.h1_title || '';
    f.meta_title = item.meta_title || '';
    f.meta_description = item.meta_description || '';
    f.intro_html = item.intro_html || '';
    f.is_active = Boolean(item.is_active);
  } else if (activeTab.value === 'blogs') {
    f.title = item.title || '';
    f.slug = item.slug || '';
    f.excerpt = item.excerpt || '';
    f.body_html = item.body_html || '';
    f.meta_title = item.meta_title || '';
    f.meta_description = item.meta_description || '';
    f.is_active = Boolean(item.is_active);
    f.featured_image = null;
  }

  showModal.value = true;
};

const submitModal = () => {
  const segment = activeTab.value;
  const f = activeForm.value;
  const needsMultipart = ['banners', 'clients', 'blogs'].includes(segment);

  if (isEditing.value && editingId.value) {
    if (needsMultipart) {
      f.transform(data => ({ ...data, _method: 'put' })).post(`/website-cms/${segment}/${editingId.value}`, {
        forceFormData: true,
        onSuccess: () => { showModal.value = false; },
      });
    } else {
      f.put(`/website-cms/${segment}/${editingId.value}`, {
        onSuccess: () => { showModal.value = false; },
      });
    }
  } else {
    f.post(`/website-cms/${segment}`, {
      forceFormData: needsMultipart,
      onSuccess: () => { showModal.value = false; f.reset(); },
    });
  }
};

const deleteItem = (segment, id, label) => {
  if (confirm(`Delete '${label}'?`)) {
    router.delete(`/website-cms/${segment}/${id}`);
  }
};
</script>
