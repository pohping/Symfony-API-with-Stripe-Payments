<?php

namespace App\Model;

class Rating
{
  private string $one;

  private string $two;

  private string $three;

  private string $four;

  private string $five;

  public function setOne(string $count)
  {
    $this->one = $count;

    return $this;
  }


  public function getOne()
  {
    return $this->one;
  }

  public function setTwo(string $count)
  {
    $this->two = $count;

    return $this;
  }

  public function getTwo()
  {
    return $this->two;
  }

  public function setThree(string $count)
  {
    $this->three = $count;

    return $this;
  }

  public function getThree()
  {
    return $this->three;
  }

  public function setFour(string $count)
  {
    $this->four = $count;

    return $this;
  }

  public function getFour()
  {
    return $this->four;
  }

  public function setFive(string $count)
  {
    $this->five = $count;

    return $this;
  }

  public function getFive()
  {
    return $this->five;
  }
}
