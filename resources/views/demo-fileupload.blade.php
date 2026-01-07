<!DOCTYPE html>
<html lang="en">
  <head></head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>File Upload Demo</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <style>
      body {
        padding: 20px;
      }
      .file-input {
        margin-bottom: 15px;
      }
    </style>
  <body>
    <div class="container">
      <h1 class="mb-4">File Upload Demo</h1>
    <form action="{{ route('store_file') }}" method="POST" enctype="multipart/form-data">        @csrf
        <div class="file-input">
          <label>Select File:</label>
          <input type="file" name="upload_file">
        </div>
        <label>Scheme id:</label>
        <input type="text" name="scheme_id" value="scheme_id" placeholder="e.g. schemes_table">
        <label>Target SQL Table Name:</label>
        <input type="text" name="target_table" value="target_table" placeholder="e.g. schemes_table">

        <label>Target SQL Column Name:</label>
        <input type="text" name="target_column" value="target_column" placeholder="e.g. file_path">

        <button type="submit" class="btn btn-primary">Upload Files</button>
       
      </form>
    </div>
  </body>
    
</html>
