<script setup>
import AppFieldLoading from '@core/components/app-form-elements/AppFieldLoading.vue'
import { isLoading, loadingTextOf, withListLoading } from '@/utils/fieldLoading'

defineOptions({
  name: 'AppCombobox',
  inheritAttrs: false,
})

const attrs = useAttrs()
const loading = computed(() => isLoading(attrs.loading))
const loadingText = computed(() => loadingTextOf(attrs))

const elementId = computed(() => {
  const attrs = useAttrs()
  const _elementIdToken = attrs.id
  const _id = useId()
  
  return _elementIdToken ? `app-combobox-${ _elementIdToken }` : _id
})

const label = computed(() => useAttrs().label)
</script>

<template>
  <div
    class="app-combobox flex-grow-1"
    :class="$attrs.class"
  >
    <VLabel
      v-if="label"
      :for="elementId"
      class="mb-1 text-body-2"
      :class="{ 'cursor-help': $attrs.help }"
      :text="label"
    >
      <AppFieldHelp :text="$attrs.help" />
    </VLabel>
    <AppFieldHelp
      v-else
      :text="$attrs.help"
    />

    <VCombobox
      v-bind="{
        ...withListLoading($attrs),
        class: null,
        label: undefined,
        help: undefined,
        variant: 'outlined',
        id: elementId,
        menuProps: {
          contentClass: [
            'app-inner-list',
            'app-combobox__content',
            'v-combobox__content',
            $attrs.multiple !== undefined ? 'v-list-select-multiple' : '',
          ],
        },
      }"
    >
      <template
        v-for="(_, name) in $slots"
        #[name]="slotProps"
      >
        <slot
          :name="name"
          v-bind="slotProps || {}"
        />
      </template>
    </VCombobox>
    <AppFieldLoading
      :active="loading"
      :text="loadingText"
    />
  </div>
</template>
