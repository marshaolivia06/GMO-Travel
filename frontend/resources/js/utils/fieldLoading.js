export const DEFAULT_LOADING_TEXT = 'Loading the options'

export const isLoading = value => value !== undefined && value !== null && value !== false && value !== 'false'

export const loadingTextOf = attrs => attrs['loading-text'] || attrs.loadingText || DEFAULT_LOADING_TEXT

export const withListLoading = attrs => {
  const { 'loading': _loading, 'loading-text': _kebab, 'loadingText': _camel, 'hide-no-data': kebab, 'hideNoData': camel, ...rest } = attrs
  const hidden = camel ?? (kebab === '' ? true : kebab)

  return { ...rest, hideNoData: isLoading(attrs.loading) ? true : hidden }
}
