# Lowest-priced priest: files to upload

Website project only (poojanilayam). No database change, no admin files.

Upload these 6 files, replacing the old ones:

```
app/Http/Controllers/Web/PoojaPriestController.php
resources/views/frontend/poojas/_plan.blade.php
resources/views/frontend/poojas/_priest-picker.blade.php
resources/views/frontend/poojas/_priests.blade.php
resources/views/frontend/poojas/show.blade.php
resources/views/frontend/priests/book.blade.php
```

Then delete the .php files inside `storage/framework/views` of the website. Keep the folder.
